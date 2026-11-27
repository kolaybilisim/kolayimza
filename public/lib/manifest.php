<?php
declare(strict_types=1);

// Doğrudan çağrılırsa yokmuş gibi davran.
if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

const MANIFEST_PATH = __DIR__ . '/../data/providers.json';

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
    $raw = @file_get_contents(__DIR__ . '/../data/live-urls.json');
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
