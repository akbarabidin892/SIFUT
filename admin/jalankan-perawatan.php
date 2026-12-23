<?php
/**
 * Tombol manual untuk tugas cron (pemantauan tanpa menunggu scheduler):
 * - tugas=jadwal: bangkitkan slot H+14 untuk semua lapangan
 * - tugas=batal : batalkan pesanan yang melewati batas pembayaran
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/service-booking.php';
require_role('admin');

if (!is_post()) {
    redirect('index.php');
}
csrf_verify();

$tugas = $_POST['tugas'] ?? '';

if ($tugas === 'jadwal') {
    $lapangans = db()->query('SELECT * FROM lapangans WHERE deleted_at IS NULL')->fetchAll();
    $totalBaru = 0;
    foreach ($lapangans as $l) {
        $totalBaru += buat_jadwal_lapangan($l);
    }
    flash('berhasil', "Pembangkitan selesai. {$totalBaru} slot baru dibuat sampai H+" . (int) config('app.hari_ke_depan') . '.');
} elseif ($tugas === 'batal') {
    $n = jalankan_batal_otomatis();
    flash('berhasil', "{$n} pesanan kedaluwarsa dibatalkan dan slotnya dilepas.");
} else {
    flash('peringatan', 'Tugas tidak dikenal.');
}

redirect('index.php');
