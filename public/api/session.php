<?php
declare(strict_types=1);

/**
 * Destek kodu: POST ile seçim için yeni kod üretir, GET ?kod= ile seçimi geri verir.
 */

require __DIR__ . '/../lib/manifest.php';
require __DIR__ . '/../lib/store.php';

const PLATFORMS = ['win32', 'win64', 'mac_intel', 'mac_arm'];

function json_out(int $status, array $data): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!rate_limit('session-new', 60, 3600)) {
            json_out(429, ['error' => 'Çok fazla istek, lütfen sonra tekrar deneyin.']);
        }
        $body = json_decode((string) file_get_contents('php://input'), true);
        $in = is_array($body) ? $body : $_POST;
        $platform = (string) ($in['platform'] ?? '');
        $providerId = (string) ($in['provider'] ?? '');
        $cardId = (string) ($in['card'] ?? '');
        if (!in_array($platform, PLATFORMS, true)
            || !preg_match('/^[a-z0-9_-]{1,40}$/', $providerId)
            || !preg_match('/^[a-z0-9_-]{1,40}$/', $cardId)) {
            json_out(400, ['error' => 'Geçersiz seçim.']);
        }
        resolve_selection(load_manifest(), $providerId, $cardId, $platform); // whitelist
        $code = create_session($platform, $providerId, $cardId);
        json_out(200, ['code' => $code, 'display' => format_code($code)]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (!rate_limit('session-get', 30, 3600)) {
            json_out(429, ['error' => 'Çok fazla deneme, lütfen sonra tekrar deneyin.']);
        }
        $code = normalize_code((string) ($_GET['kod'] ?? ''));
        $row = $code ? find_session($code) : null;
        if (!$row) {
            json_out(404, ['error' => 'Kod bulunamadı.']);
        }
        log_event($row['code'], 'restored');
        json_out(200, [
            'code' => $row['code'],
            'display' => format_code($row['code']),
            'platform' => $row['platform'],
            'provider' => $row['provider'],
            'card' => $row['card'],
        ]);
    }

    json_out(405, ['error' => 'Yöntem desteklenmiyor.']);
} catch (Throwable $e) {
    json_out(500, ['error' => 'Kayıt servisi şu anda kullanılamıyor.']);
}
