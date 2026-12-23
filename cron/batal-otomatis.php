<?php
/**
 * Batal otomatis — pengganti `php artisan booking:kedaluwarsa` + scheduler.
 * Pesanan menunggu_pembayaran yang melewati kedaluwarsa_pada dibatalkan,
 * slot dilepas, dan penyewa diberi notifikasi. Pesanan menunggu_verifikasi
 * TIDAK pernah kedaluwarsa otomatis — itu tanggungan admin.
 *
 * Jadwalkan tiap 5 menit (contoh crontab: "setiap 5 menit" -> "0,5,10,15,20,25,30,35,40,45,50,55 * * * *"):
 *   Linux (crontab):      php /path/sifut/cron/batal-otomatis.php
 *   Windows (Task Scheduler): tiap 5 menit -> php C:\laragon\www\sifut\cron\batal-otomatis.php
 */

if (PHP_SAPI !== 'cli') {
    exit("Skrip ini hanya boleh dijalankan dari CLI.\n");
}

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/service-booking.php';

$n = jalankan_batal_otomatis();
echo date('Y-m-d H:i:s') . " — {$n} pesanan kedaluwarsa dibatalkan.\n";
