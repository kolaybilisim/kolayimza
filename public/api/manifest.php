<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

$path = __DIR__ . '/../data/providers.json';
$raw = @file_get_contents($path);
if ($raw === false) {
    http_response_code(500);
    echo json_encode(['error' => 'manifest okunamadı']);
    exit;
}

echo $raw;
