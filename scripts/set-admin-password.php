<?php
// Kullanım: php scripts/set-admin-password.php [--generate]
// Terminalde şifre sorar; terminal yoksa (veya --generate ile) rastgele şifre üretip gösterir.
// Yönetim ekranı şifresinin hash'ini veri dizinindeki .env dosyasına yazar.
if (PHP_SAPI !== 'cli') { exit(1); }
if (!getenv('EIMZA_DATA_DIR')) {
    putenv('EIMZA_DATA_DIR=/var/www/clients/client1/web23/private/eimza-data');
}
require __DIR__ . '/../public/lib/store.php';

$interactive = function_exists('posix_isatty') && posix_isatty(STDIN);

if (!$interactive || in_array('--generate', $argv, true)) {
    // Etkileşimli terminal yok (veya istendi): güçlü bir şifre üret ve bir kez göster.
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $pass = '';
    for ($i = 0; $i < 16; $i++) {
        $pass .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    env_set('ADMIN_PASSWORD_HASH', password_hash($pass, PASSWORD_DEFAULT));
    fwrite(STDOUT, "Yönetim şifresi üretildi (bir daha gösterilmez, kaydedin):\n\n    $pass\n\n");
    exit(0);
}

fwrite(STDOUT, 'Yeni yönetim şifresi (en az 10 karakter): ');
shell_exec('stty -echo 2>/dev/null');
$a = trim((string) fgets(STDIN));
shell_exec('stty echo 2>/dev/null');
fwrite(STDOUT, "\nTekrar: ");
shell_exec('stty -echo 2>/dev/null');
$b = trim((string) fgets(STDIN));
shell_exec('stty echo 2>/dev/null');
fwrite(STDOUT, "\n");

if ($a !== $b || strlen($a) < 10) {
    fwrite(STDERR, "Şifreler eşleşmiyor veya 10 karakterden kısa.\n");
    exit(1);
}
env_set('ADMIN_PASSWORD_HASH', password_hash($a, PASSWORD_DEFAULT));
fwrite(STDOUT, "Yönetim şifresi güncellendi.\n");
