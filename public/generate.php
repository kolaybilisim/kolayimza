<?php
declare(strict_types=1);

/**
 * Kolay Bilişim e-İmza Kurulum Yardımcısı — betik üreteci.
 * Tüm girdiler data/providers.json içindeki değerlere karşı whitelist
 * doğrulamasından geçer; serbest metin asla üretilen betiğe gömülmez.
 */

require __DIR__ . '/lib/manifest.php';
require __DIR__ . '/lib/store.php';

const BASE_URL = 'https://eimza.kolaybilisim.com';
const TEMPLATES_DIR = __DIR__ . '/templates';

const WINDOWS_PLATFORMS = ['win32', 'win64'];
const MACOS_PLATFORMS = ['mac_intel', 'mac_arm'];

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

// Destek kodu (isteğe bağlı): yalnızca kayıtlı ve aynı seçime ait kod kabul edilir.
$supportCode = '';
$codeParam = normalize_code((string) ($_GET['kod'] ?? ''));
if ($codeParam !== null) {
    try {
        $row = find_session($codeParam);
        if ($row && $row['platform'] === $platform && $row['provider'] === $providerId && $row['card'] === $cardId) {
            $supportCode = $codeParam;
            if ($format !== 'raw') {
                log_event($supportCode, 'download', null, 'info', $format);
            }
        }
    } catch (Throwable $e) {
        $supportCode = ''; // kayıt servisi çalışmasa bile betik üretilir
    }
}

$rawQuery = ['provider' => $providerId, 'card' => $cardId, 'platform' => $platform, 'format' => 'raw'];
if ($supportCode !== '') {
    $rawQuery['kod'] = $supportCode;
}
$rawUrl = BASE_URL . '/generate.php?' . http_build_query($rawQuery);

function fill_common(string $tpl, string $code, string $rawUrl): string
{
    return str_replace(
        ['{{KOD}}', '{{KOD_GOSTER}}', '{{REPORT_URL}}', '{{SELF_URL}}'],
        [$code, $code !== '' ? format_code($code) : '', BASE_URL . '/api/report.php', $rawUrl],
        $tpl
    );
}

$generatedAt = date('Y-m-d H:i');
$providerName = (string) $selection['provider']['name'];
$cardName = (string) $selection['card']['name'];

if ($isWindows) {
    if ($format === 'bat') {
        $output = str_replace('{{RAW_URL}}', $rawUrl, render_template('windows.bat.tpl'));
        $downloadName = "eimza-kurulum-{$providerId}-{$cardId}.bat";
        $contentType = 'application/bat';
    } else { // ps1 or raw
        $tpl = render_template('windows.ps1.tpl');
        $tpl = str_replace('{{PROVIDER_NAME}}', $providerName, $tpl);
        $tpl = str_replace('{{CARD_NAME}}', $cardName, $tpl);
        $tpl = str_replace('{{GENERATED_AT}}', $generatedAt, $tpl);
        $output = str_replace('{{COMPONENTS}}', build_components_ps1($components), fill_common($tpl, $supportCode, $rawUrl));
        $downloadName = "eimza-kurulum-{$providerId}-{$cardId}.ps1";
        $contentType = $format === 'raw' ? 'text/plain' : 'application/octet-stream';
    }
} else { // macos
    $tpl = render_template('macos.sh.tpl');
    $tpl = str_replace('{{PROVIDER_NAME}}', $providerName, $tpl);
    $tpl = str_replace('{{CARD_NAME}}', $cardName, $tpl);
    $tpl = str_replace('{{GENERATED_AT}}', $generatedAt, $tpl);
    $output = str_replace('{{COMPONENTS}}', build_components_sh($components), fill_common($tpl, $supportCode, $rawUrl));
    $downloadName = "eimza-kurulum-{$providerId}-{$cardId}.sh";
    $contentType = $format === 'raw' ? 'text/plain' : 'application/octet-stream';
}

header('Content-Type: ' . $contentType . '; charset=utf-8');
if ($format !== 'raw') {
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
}
header('Cache-Control: no-store');
echo $output;
