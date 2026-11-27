<?php
declare(strict_types=1);

// Doğrudan çağrılırsa yokmuş gibi davran.
if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

/**
 * Destek kodu / kurulum kaydı deposu (SQLite). Veri docroot dışında tutulur:
 * <web>/../private/eimza-data/ (EIMZA_DATA_DIR ile değiştirilebilir).
 */

const RETENTION_DAYS = 90;
const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
const EVENT_TYPES = ['created', 'restored', 'download', 'start', 'component', 'finish'];
const EVENT_STATUSES = ['ok', 'fail', 'manual', 'info'];

function data_dir(): string
{
    $dir = getenv('EIMZA_DATA_DIR') ?: dirname(__DIR__, 2) . '/private/eimza-data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

/** @return array<string,string> */
function env_all(): array
{
    $path = data_dir() . '/.env';
    $out = [];
    foreach (@file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if ($line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $out[trim($k)] = trim($v);
    }
    return $out;
}

function env_get(string $key): ?string
{
    return env_all()[$key] ?? null;
}

function env_set(string $key, string $value): void
{
    $all = env_all();
    $all[$key] = $value;
    $lines = [];
    foreach ($all as $k => $v) {
        $lines[] = $k . '=' . $v;
    }
    $path = data_dir() . '/.env';
    file_put_contents($path, implode("\n", $lines) . "\n", LOCK_EX);
    @chmod($path, 0600);
}

function ip_salt(): string
{
    $salt = env_get('IP_SALT');
    if ($salt === null || $salt === '') {
        $salt = bin2hex(random_bytes(16));
        env_set('IP_SALT', $salt);
    }
    return $salt;
}

/** IP asla saklanmaz; yalnızca istek sınırı için tuzlu hash kullanılır. */
function client_hash(): string
{
    return substr(hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), ip_salt()), 0, 24);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $new = !is_file(data_dir() . '/eimza.sqlite');
    $pdo = new PDO('sqlite:' . data_dir() . '/eimza.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec('PRAGMA busy_timeout=3000');
    $pdo->exec('CREATE TABLE IF NOT EXISTS sessions (
        code TEXT PRIMARY KEY, platform TEXT NOT NULL, provider TEXT NOT NULL, card TEXT NOT NULL,
        created_at INTEGER NOT NULL, last_seen_at INTEGER NOT NULL)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS events (
        id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL, at INTEGER NOT NULL, type TEXT NOT NULL,
        component_key TEXT, status TEXT, detail TEXT, os_info TEXT)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS events_code ON events(code, at)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS ratelimit (
        bucket TEXT PRIMARY KEY, window_start INTEGER NOT NULL, count INTEGER NOT NULL)');
    if ($new) {
        @chmod(data_dir() . '/eimza.sqlite', 0600);
    }
    // Zaman zaman eski kayıtları temizle (~%1).
    if (random_int(1, 100) === 1) {
        cleanup($pdo);
    }
    return $pdo;
}

function cleanup(?PDO $pdo = null): int
{
    $pdo = $pdo ?? db();
    $limit = time() - RETENTION_DAYS * 86400;
    $n = 0;
    $st = $pdo->prepare('DELETE FROM events WHERE code IN (SELECT code FROM sessions WHERE created_at < ?)');
    $st->execute([$limit]);
    $n += $st->rowCount();
    $st = $pdo->prepare('DELETE FROM sessions WHERE created_at < ?');
    $st->execute([$limit]);
    $n += $st->rowCount();
    $pdo->prepare('DELETE FROM ratelimit WHERE window_start < ?')->execute([time() - 86400]);
    return $n;
}

function new_code(): string
{
    $code = '';
    for ($i = 0; $i < 8; $i++) {
        $code .= CODE_ALPHABET[random_int(0, strlen(CODE_ALPHABET) - 1)];
    }
    return $code;
}

function format_code(string $code): string
{
    return substr($code, 0, 4) . '-' . substr($code, 4);
}

/** Kullanıcı girişini (tire, boşluk, küçük harf) normalleştirir; geçersizse null. */
function normalize_code(string $input): ?string
{
    $c = strtoupper(preg_replace('/[\s-]+/', '', $input) ?? '');
    return preg_match('/^[' . CODE_ALPHABET . ']{8}$/', $c) ? $c : null;
}

function create_session(string $platform, string $provider, string $card): string
{
    $pdo = db();
    $now = time();
    for ($try = 0; $try < 5; $try++) {
        $code = new_code();
        try {
            $pdo->prepare('INSERT INTO sessions (code, platform, provider, card, created_at, last_seen_at) VALUES (?,?,?,?,?,?)')
                ->execute([$code, $platform, $provider, $card, $now, $now]);
            log_event($code, 'created');
            return $code;
        } catch (PDOException $e) {
            // kod çakışması: yeniden dene
        }
    }
    throw new RuntimeException('Kod üretilemedi.');
}

function find_session(string $code): ?array
{
    $st = db()->prepare('SELECT * FROM sessions WHERE code = ?');
    $st->execute([$code]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function clean_text(?string $s, int $max): string
{
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $s) ?? '';
    return mb_substr($s, 0, $max);
}

function log_event(string $code, string $type, ?string $key = null, ?string $status = null, ?string $detail = null, ?string $os = null): bool
{
    if (!in_array($type, EVENT_TYPES, true)) {
        return false;
    }
    $pdo = db();
    $st = $pdo->prepare('SELECT COUNT(*) FROM events WHERE code = ?');
    $st->execute([$code]);
    if ((int) $st->fetchColumn() >= 300) {
        return false;
    }
    $pdo->prepare('INSERT INTO events (code, at, type, component_key, status, detail, os_info) VALUES (?,?,?,?,?,?,?)')
        ->execute([$code, time(), $type, $key, $status, clean_text($detail, 500), clean_text($os, 120)]);
    $pdo->prepare('UPDATE sessions SET last_seen_at = ? WHERE code = ?')->execute([time(), $code]);
    return true;
}

// --- İstek sınırı ---

function rate_count(string $bucket, int $windowSec): int
{
    $st = db()->prepare('SELECT window_start, count FROM ratelimit WHERE bucket = ?');
    $st->execute([$bucket]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row || (int) $row['window_start'] < time() - $windowSec) {
        return 0;
    }
    return (int) $row['count'];
}

function rate_hit(string $bucket, int $windowSec): int
{
    $pdo = db();
    $now = time();
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT window_start, count FROM ratelimit WHERE bucket = ?');
    $st->execute([$bucket]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row || (int) $row['window_start'] < $now - $windowSec) {
        $pdo->prepare('REPLACE INTO ratelimit (bucket, window_start, count) VALUES (?,?,1)')->execute([$bucket, $now]);
        $count = 1;
    } else {
        $count = (int) $row['count'] + 1;
        $pdo->prepare('UPDATE ratelimit SET count = ? WHERE bucket = ?')->execute([$count, $bucket]);
    }
    $pdo->commit();
    return $count;
}

/** İsteği sayar; sınır aşıldıysa false döner. */
function rate_limit(string $name, int $max, int $windowSec): bool
{
    return rate_hit($name . ':' . client_hash(), $windowSec) <= $max;
}
