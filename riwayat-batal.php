<?php
/**
 * B6 langkah 2 — Pembatalan pesanan oleh penyewa (REQ-5.2).
 * Hanya boleh sebelum terkonfirmasi; slot dilepas dalam transaksi yang sama.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/service-booking.php';
require_role('penyewa');

if (!is_post()) {
    redirect('riwayat.php');
}
csrf_verify();

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$booking = $bookingId ? info_booking_lengkap($bookingId) : null;

if (!$booking) {
    abort_page(404, 'Pesanan tidak ditemukan', 'Pesanan yang dimuat tidak ada.');
}
if (!policy_batalkan(auth_user(), $booking)) {
    abort_page(403, 'Akses ditolak', 'Pesanan yang sudah terkonfirmasi tidak dapat dibatalkan.');
}

try {
    batalkan_booking($bookingId, 'Dibatalkan penyewa');
    flash('berhasil', 'Pesanan ' . kode_booking($bookingId) . ' dibatalkan. Slot sudah dilepas.');
} catch (TransisiTidakSah $e) {
    flash('gagal', $e->getMessage());
} catch (Throwable $e) {
    flash('gagal', 'Gagal membatalkan pesanan. Coba lagi.');
}

redirect('riwayat-detail.php?id=' . $bookingId);
