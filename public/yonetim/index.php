<?php
declare(strict_types=1);

require __DIR__ . '/../lib/store.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'");

session_name('eimza_admin');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/yonetim',
    'secure' => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function page(string $title, string $body): void
{
    echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>' . h($title) . ' | e-İmza Yönetim</title><style>'
        . 'body{font-family:-apple-system,system-ui,"Segoe UI",sans-serif;background:#f4f6f8;color:#16181d;margin:0;padding:1.2rem}'
        . '.wrap{max-width:960px;margin:0 auto}h1{font-size:1.15rem;margin:0 0 1rem}'
        . '.card{background:#fff;border:1px solid #e3e6ea;border-radius:12px;padding:1rem 1.2rem;margin-bottom:1rem}'
        . 'table{width:100%;border-collapse:collapse;font-size:.85rem}th,td{text-align:left;padding:.45rem .5rem;border-bottom:1px solid #eef0f2;vertical-align:top}'
        . 'th{color:#65707d;font-weight:600}a{color:#0b5fff;text-decoration:none}'
        . 'input[type=text],input[type=password]{padding:.5rem .6rem;border:1px solid #ccd1d7;border-radius:8px;font-size:.9rem}'
        . 'button{padding:.5rem .9rem;border:0;border-radius:8px;background:#0b5fff;color:#fff;font-size:.9rem;cursor:pointer}'
        . '.badge{display:inline-block;padding:.08rem .5rem;border-radius:999px;font-size:.72rem;font-weight:600}'
        . '.ok{background:#dcfce7;color:#166534}.fail{background:#fee2e2;color:#991b1b}.manual{background:#fff4e5;color:#9a5b00}.info{background:#e8eefc;color:#1d4ed8}'
        . '.muted{color:#65707d}.top{display:flex;justify-content:space-between;align-items:center}.scroll{overflow-x:auto}'
        . '</style></head><body><div class="wrap">' . $body . '</div></body></html>';
    exit;
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

$hash = env_get('ADMIN_PASSWORD_HASH');
if (!$hash) {
    page('Kurulum', '<div class="card"><h1>Yönetim şifresi tanımlı değil</h1>'
        . '<p>Sunucuda şunu çalıştırın: <code>php scripts/set-admin-password.php</code></p></div>');
}

$ipKey = 'login:' . client_hash();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        page('Hata', '<div class="card">Geçersiz istek. Sayfayı yenileyip tekrar deneyin.</div>');
    }
    if (($_POST['action'] ?? '') === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: /yonetim/');
        exit;
    }
    if (($_POST['action'] ?? '') === 'login') {
        if (rate_count($ipKey, 900) >= 5) {
            $error = 'Çok fazla hatalı deneme. 15 dakika sonra tekrar deneyin.';
        } elseif (password_verify((string) ($_POST['password'] ?? ''), $hash)) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            header('Location: /yonetim/');
            exit;
        } else {
            rate_hit($ipKey, 900);
            $error = 'Şifre hatalı.';
        }
    }
}

if (empty($_SESSION['admin'])) {
    page('Giriş', '<div class="card" style="max-width:340px;margin:3rem auto"><h1>Yönetim girişi</h1>'
        . ($error ? '<p class="badge fail">' . h($error) . '</p>' : '')
        . '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="login">'
        . '<p><input type="password" name="password" placeholder="Şifre" autofocus required style="width:100%"></p>'
        . '<button type="submit">Giriş</button></form></div>');
}

// --- Oturum açık ---

$logout = '<form method="post" style="margin:0">' . csrf_field() . '<input type="hidden" name="action" value="logout"><button type="submit">Çıkış</button></form>';
$pdo = db();

$code = normalize_code((string) ($_GET['kod'] ?? ''));
if ($code !== null && ($s = find_session($code))) {
    $ev = $pdo->prepare('SELECT * FROM events WHERE code = ? ORDER BY id');
    $ev->execute([$code]);
    $rows = '';
    foreach ($ev->fetchAll(PDO::FETCH_ASSOC) as $e) {
        $cls = in_array($e['status'], ['ok', 'fail', 'manual', 'info'], true) ? $e['status'] : 'info';
        $rows .= '<tr><td>' . h(date('d.m.Y H:i:s', (int) $e['at'])) . '</td><td>' . h($e['type']) . '</td><td>' . h($e['component_key']) . '</td>'
            . '<td>' . ($e['status'] ? '<span class="badge ' . $cls . '">' . h($e['status']) . '</span>' : '') . '</td>'
            . '<td>' . h($e['detail']) . '</td><td class="muted">' . h($e['os_info']) . '</td></tr>';
    }
    page('Oturum ' . $code, '<div class="top"><h1><a href="/yonetim/">&larr; Liste</a> &nbsp; ' . h(format_code($code)) . '</h1>' . $logout . '</div>'
        . '<div class="card"><b>' . h($s['provider']) . ' / ' . h($s['card']) . '</b> &middot; ' . h($s['platform'])
        . ' <span class="muted">&middot; oluşturuldu ' . h(date('d.m.Y H:i', (int) $s['created_at'])) . '</span></div>'
        . '<div class="card scroll"><table><tr><th>Zaman</th><th>Olay</th><th>Bileşen</th><th>Durum</th><th>Ayrıntı</th><th>Sistem</th></tr>' . $rows . '</table></div>');
}

$search = normalize_code((string) ($_GET['ara'] ?? ''));
if ($search !== null) {
    header('Location: /yonetim/?kod=' . $search);
    exit;
}

$list = $pdo->query('SELECT s.*,
    (SELECT COUNT(*) FROM events e WHERE e.code = s.code AND e.type = "download") AS dl,
    (SELECT COUNT(*) FROM events e WHERE e.code = s.code AND e.type = "start") AS st,
    (SELECT COUNT(*) FROM events e WHERE e.code = s.code AND e.type = "component" AND e.status = "fail") AS fails,
    (SELECT status FROM events e WHERE e.code = s.code AND e.type = "finish" ORDER BY id DESC LIMIT 1) AS fin
    FROM sessions s ORDER BY s.last_seen_at DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);

$rows = '';
foreach ($list as $r) {
    if ($r['fin'] === 'ok') { $state = '<span class="badge ok">tamamlandı</span>'; }
    elseif ($r['fin'] === 'manual' && (int) $r['fails'] === 0) { $state = '<span class="badge manual">manuel adım bekliyor</span>'; }
    elseif ($r['fin'] === 'fail' || (int) $r['fails'] > 0) { $state = '<span class="badge fail">' . (int) $r['fails'] . ' hata</span>'; }
    elseif ((int) $r['st'] > 0) { $state = '<span class="badge info">çalışıyor</span>'; }
    elseif ((int) $r['dl'] > 0) { $state = '<span class="badge manual">indirildi</span>'; }
    else { $state = '<span class="badge info">oluşturuldu</span>'; }
    $rows .= '<tr><td><a href="/yonetim/?kod=' . h($r['code']) . '">' . h(format_code($r['code'])) . '</a></td>'
        . '<td>' . h(date('d.m.Y H:i', (int) $r['last_seen_at'])) . '</td><td>' . h($r['platform']) . '</td>'
        . '<td>' . h($r['provider']) . ' / ' . h($r['card']) . '</td><td>' . $state . '</td></tr>';
}
page('Oturumlar', '<div class="top"><h1>Destek oturumları <span class="muted">(son 100, ' . RETENTION_DAYS . ' gün saklanır)</span></h1>' . $logout . '</div>'
    . '<div class="card"><form method="get"><input type="text" name="ara" placeholder="Destek kodu ara (XXXX-XXXX)" maxlength="12"> <button type="submit">Ara</button></form></div>'
    . '<div class="card scroll"><table><tr><th>Kod</th><th>Son hareket</th><th>Platform</th><th>Sağlayıcı / kart</th><th>Durum</th></tr>' . $rows . '</table></div>');
