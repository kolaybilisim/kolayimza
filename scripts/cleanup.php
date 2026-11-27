<?php
// 90 günden eski destek oturumlarını ve olaylarını siler. pull-release.sh çağırır.
if (PHP_SAPI !== 'cli') { exit(1); }
if (!getenv('EIMZA_DATA_DIR')) {
    putenv('EIMZA_DATA_DIR=/var/www/clients/client1/web23/private/eimza-data');
}
require __DIR__ . '/../public/lib/store.php';
if (is_file(data_dir() . '/eimza.sqlite')) {
    echo 'Temizlenen kayıt: ' . cleanup() . "\n";
}
