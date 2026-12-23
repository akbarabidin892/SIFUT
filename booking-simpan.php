<?php
/**
 * B4 langkah 3 — Simpan pesanan. Aturan bentrok ditangani BookingService::buat()
 * di dalam transaksi dengan kunci baris slot (REQ-3.2: satu slot satu pengguna).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/service-booking.php';
require_role('penyewa');

if (!is_post()) {
    redirect('lapangan.php');
}
csrf_verify();

$jadwalId = (int) ($_POST['jadwal_id'] ?? 0);
$user = auth_user();

try {
    $hasil = buat_booking((int) $user['id'], $jadwalId);
} catch (SlotTidakTersedia $e) {
    flash('gagal', 'Slot ini sudah dipesan pengguna lain atau sudah lewat. Pilih jam lain.');
    redirect('lapangan.php');
}

flash(
    'berhasil',
    'Pesanan ' . kode_booking($hasil['id']) . ' dibuat. Unggah bukti pembayaran sebelum '
    . date('d M Y, H.i', $hasil['kedaluwarsa']) . ' WIB.'
);
redirect('riwayat-detail.php?id=' . $hasil['id']);
