<?php
/**
 * Pembangkit jadwal — pengganti `php artisan jadwal:buat` pada panduan.
 * Membuat slot per 1 jam untuk semua lapangan sampai H+14 (config app.hari_ke_depan).
 * Idempoten: aman dijalankan berulang.
 *
 * Jadwalkan harian, mis. 00.10:
 *   Linux (crontab):  10 0 * * * php /path/sifut/cron/buat-jadwal.php
 *   Windows (Task Scheduler): php C:\laragon\www\sifut\cron\buat-jadwal.php
 */

if (PHP_SAPI !== 'cli') {
    exit("Skrip ini hanya boleh dijalankan dari CLI.\n");
}

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/service-booking.php';

$lapangans = db()->query('SELECT * FROM lapangans WHERE deleted_at IS NULL')->fetchAll();

if (!$lapangans) {
    echo "Tidak ada lapangan. Daftarkan lapangan lewat panel admin dulu.\n";
    exit(0);
}

$total = 0;
foreach ($lapangans as $l) {
    $n = buat_jadwal_lapangan($l);
    echo sprintf("- %s : %d slot baru (sampai H+%d)\n", $l['nama'], $n, (int) config('app.hari_ke_depan'));
    $total += $n;
}
echo "Selesai. Total {$total} slot baru dibuat.\n";
