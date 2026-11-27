<?php
declare(strict_types=1);

/**
 * Kolay Bilişim e-İmza Kurulum Yardımcısı — betik üreteci.
 * Tüm girdiler data/providers.json içindeki değerlere karşı whitelist
 * doğrulamasından geçer; serbest metin asla üretilen betiğe gömülmez.
 */

const BASE_URL = 'https://eimza.kolaybilisim.com';
const MANIFEST_PATH = __DIR__ . '/data/providers.json';
const TEMPLATES_DIR = __DIR__ . '/templates';

const WINDOWS_PLATFORMS = ['win32', 'win64'];
const MACOS_PLATFORMS = ['mac_intel', 'mac_arm'];

function fail(int $code, string $message): void
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message . "\n";
    exit;
}

function load_manifest(): array
{
    $raw = @file_get_contents(MANIFEST_PATH);
    if ($raw === false) {
        fail(500, 'Manifest okunamadı.');
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        fail(500, 'Manifest ayrıştırılamadı.');
    }
    return apply_live_urls($data);
}

/** scripts/update-live-urls.sh'ın yazdığı güncel ArkSigner linklerini bindirir. */
function apply_live_urls(array $manifest): array
{
    $raw = @file_get_contents(__DIR__ . '/data/live-urls.json');
    $live = $raw !== false ? json_decode($raw, true) : null;
    $ark = is_array($live) ? ($live['arksigner'] ?? null) : null;
    if (!is_array($ark)) {
        return $manifest;
    }
    foreach ($manifest['providers'] ?? [] as $pi => $provider) {
        foreach ($provider['cards'] ?? [] as $ci => $card) {
            foreach ($card['components'] ?? [] as $plat => $list) {
                foreach ($list as $ki => $c) {
                    $type = $c['installerType'] ?? '';
                    if (($c['key'] ?? '') === 'arksigner' && isset($ark[$type])
                        && preg_match('#^https://downloadark\.com/[A-Za-z0-9._-]+$#', (string) $ark[$type])) {
                        $manifest['providers'][$pi]['cards'][$ci]['components'][$plat][$ki]['url'] = $ark[$type];
                    }
                }
            }
        }
    }
    return $manifest;
}

/** @return array{provider: array, card: array, components: array} */
function resolve_selection(array $manifest, string $providerId, string $cardId, string $platform): array
{
    foreach ($manifest['providers'] ?? [] as $provider) {
        if (($provider['id'] ?? null) !== $providerId) {
            continue;
        }
        foreach ($provider['cards'] ?? [] as $card) {
            if (($card['id'] ?? null) !== $cardId) {
                continue;
            }
            $components = $card['components'][$platform] ?? null;
            if ($components === null) {
                fail(400, 'Bu kart/platform kombinasyonu desteklenmiyor.');
            }
            return ['provider' => $provider, 'card' => $card, 'components' => $components];
        }
    }
    fail(400, 'Geçersiz sağlayıcı/kart seçimi.');
}

function render_template(string $name): string
{
    $path = TEMPLATES_DIR . '/' . $name;
    $content = @file_get_contents($path);
    if ($content === false) {
        fail(500, 'Şablon bulunamadı: ' . $name);
    }
    return $content;
}

function escape_ps1(string $value): string
{
    return "'" . str_replace("'", "''", $value) . "'";
}

function escape_sh(string $value): string
{
    return "'" . str_replace("'", "'\\''", $value) . "'";
}

const PS1_INSTALLER_TYPES = ['exe', 'msi', 'zip', 'jre-zip', 'page'];
const SH_INSTALLER_TYPES = ['pkg', 'dmg', 'zip', 'page'];
const EXTENSIONLESS_TYPE_EXT = ['jre-zip' => 'zip'];

function build_components_ps1(array $components): string
{
    $blocks = [];
    foreach ($components as $c) {
        $type = (string) ($c['installerType'] ?? 'exe');
        if (!in_array($type, PS1_INSTALLER_TYPES, true)) {
            $type = 'exe';
        }
        $name = escape_ps1((string) $c['name']);
        $url = escape_ps1((string) $c['url']);
        $ext = pathinfo((string) $c['url'], PATHINFO_EXTENSION);
        $ext = preg_match('/^[a-zA-Z0-9]{1,5}$/', $ext) ? $ext : (EXTENSIONLESS_TYPE_EXT[$type] ?? $type);
        $fileName = escape_ps1(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $c['key']) . '.' . $ext);
        $silent = $c['silentArgs'] ?? null;
        $silentArg = $silent ? escape_ps1((string) $silent) : '$null';
        $required = empty($c['optional']) ? '$true' : '$false';
        $blocks[] = "Kur-Bilesen -Ad {$name} -Url {$url} -DosyaAdi {$fileName} -Tip " . escape_ps1($type) . " -SessizParametre {$silentArg} -Zorunlu {$required}";
    }
    return implode("\n", $blocks);
}

function build_components_sh(array $components): string
{
    $blocks = [];
    foreach ($components as $c) {
        $type = (string) ($c['installerType'] ?? 'pkg');
        if (!in_array($type, SH_INSTALLER_TYPES, true)) {
            $type = 'pkg';
        }
        $name = escape_sh((string) $c['name']);
        $url = escape_sh((string) $c['url']);
        $ext = pathinfo((string) $c['url'], PATHINFO_EXTENSION);
        $ext = preg_match('/^[a-zA-Z0-9]{1,5}$/', $ext) ? $ext : $type;
        $fileName = escape_sh(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $c['key']) . '.' . $ext);
        $blocks[] = "kur_bilesen {$name} {$url} {$fileName} " . escape_sh($type);
    }
    return implode("\n", $blocks);
}

// --- Girdi doğrulama (whitelist: sadece manifestte var olan id'ler kabul edilir) ---

$providerId = (string) ($_GET['provider'] ?? '');
$cardId = (string) ($_GET['card'] ?? '');
$platform = (string) ($_GET['platform'] ?? '');
$format = (string) ($_GET['format'] ?? 'raw');

$allPlatforms = array_merge(WINDOWS_PLATFORMS, MACOS_PLATFORMS);
if (!in_array($platform, $allPlatforms, true)) {
    fail(400, 'Geçersiz platform. Beklenen: ' . implode(', ', $allPlatforms));
}
$isWindows = in_array($platform, WINDOWS_PLATFORMS, true);

if (!in_array($format, ['ps1', 'bat', 'sh', 'raw'], true)) {
    fail(400, 'Geçersiz format.');
}
if ($isWindows && !in_array($format, ['ps1', 'bat', 'raw'], true)) {
    fail(400, 'Windows için format ps1, bat veya raw olmalı.');
}
if (!$isWindows && !in_array($format, ['sh', 'raw'], true)) {
    fail(400, 'macOS için format sh veya raw olmalı.');
}
if (!preg_match('/^[a-z0-9_-]{1,40}$/', $providerId) || !preg_match('/^[a-z0-9_-]{1,40}$/', $cardId)) {
    fail(400, 'Geçersiz sağlayıcı/kart kimliği.');
}

$manifest = load_manifest();
$selection = resolve_selection($manifest, $providerId, $cardId, $platform);
$components = $selection['components'];

if (count($components) === 0) {
    fail(400, 'Bu kombinasyon için henüz tanımlı bileşen yok.');
}

$generatedAt = date('Y-m-d H:i');
$providerName = (string) $selection['provider']['name'];
$cardName = (string) $selection['card']['name'];

if ($isWindows) {
    if ($format === 'bat') {
        $rawUrl = BASE_URL . '/generate.php?' . http_build_query([
            'provider' => $providerId,
            'card' => $cardId,
            'platform' => $platform,
            'format' => 'raw',
        ]);
        $output = str_replace('{{RAW_URL}}', $rawUrl, render_template('windows.bat.tpl'));
        $downloadName = "eimza-kurulum-{$providerId}-{$cardId}.bat";
        $contentType = 'application/bat';
    } else { // ps1 or raw
        $tpl = render_template('windows.ps1.tpl');
        $tpl = str_replace('{{PROVIDER_NAME}}', $providerName, $tpl);
        $tpl = str_replace('{{CARD_NAME}}', $cardName, $tpl);
        $tpl = str_replace('{{GENERATED_AT}}', $generatedAt, $tpl);
        $output = str_replace('{{COMPONENTS}}', build_components_ps1($components), $tpl);
        $downloadName = "eimza-kurulum-{$providerId}-{$cardId}.ps1";
        $contentType = $format === 'raw' ? 'text/plain' : 'application/octet-stream';
    }
} else { // macos
    $tpl = render_template('macos.sh.tpl');
    $tpl = str_replace('{{PROVIDER_NAME}}', $providerName, $tpl);
    $tpl = str_replace('{{CARD_NAME}}', $cardName, $tpl);
    $tpl = str_replace('{{GENERATED_AT}}', $generatedAt, $tpl);
    $output = str_replace('{{COMPONENTS}}', build_components_sh($components), $tpl);
    $downloadName = "eimza-kurulum-{$providerId}-{$cardId}.sh";
    $contentType = $format === 'raw' ? 'text/plain' : 'application/octet-stream';
}

header('Content-Type: ' . $contentType . '; charset=utf-8');
if ($format !== 'raw') {
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
}
header('Cache-Control: no-store');
echo $output;
