<?php
declare(strict_types=1);

/**
 * Üretilen betiklerin kurulum sonucunu bildirdiği uç nokta. Her durumda 204 döner,
 * betiğin çalışmasını asla engellemez.
 */

require __DIR__ . '/../lib/manifest.php';
require __DIR__ . '/../lib/store.php';

http_response_code(204);

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !rate_limit('report', 1000, 3600)) {
        exit;
    }
    $code = normalize_code((string) ($_POST['kod'] ?? ''));
    $type = (string) ($_POST['type'] ?? '');
    $status = (string) ($_POST['status'] ?? '');
    $key = (string) ($_POST['key'] ?? '');
    if (!$code || !in_array($type, ['start', 'component', 'finish'], true)
        || !in_array($status, EVENT_STATUSES, true)
        || ($key !== '' && !preg_match('/^[a-z0-9_-]{1,40}$/', $key))
        || !find_session($code)) {
        exit;
    }
    log_event($code, $type, $key !== '' ? $key : null, $status,
        clean_text((string) ($_POST['detail'] ?? ''), 500), clean_text((string) ($_POST['os'] ?? ''), 120));
} catch (Throwable $e) {
    // sessizce yut
}
