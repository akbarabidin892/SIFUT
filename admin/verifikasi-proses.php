<?php
/** B8 langkah 3 — Proses Terima/Tolak bukti (REQ-7.2) lewat BookingService::verifikasi(). */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/service-booking.php';
require_role('admin');

if (!is_post()) {
    redirect('verifikasi.php');
}
csrf_verify();

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$aksi      = $_POST['aksi'] ?? '';
$alasan    = trim($_POST['alasan'] ?? '');

if ($bookingId <= 0 || !in_array($aksi, ['terima', 'tolak'], true)) {
    flash('gagal', 'Aksi tidak dikenal.');
    redirect('admin/verifikasi.php');
}

if ($aksi === 'tolak' && $alasan === '') {
    flash('gagal', 'Alasan penolakan wajib diisi.');
    redirect('admin/verifikasi-detail.php?id=' . $bookingId);
}

$adminId = (int) auth_user()['id'];

try {
    $hasil = verifikasi_booking($bookingId, $aksi, $adminId, $alasan !== '' ? $alasan : null);
    if ($hasil['status'] === 'terkonfirmasi') {
        flash('berhasil', 'Pembayaran ' . kode_booking($bookingId) . ' diterima. Pesanan kini terkonfirmasi dan penyewa diberi tahu.');
    } else {
        flash('berhasil', 'Bukti ' . kode_booking($bookingId) . ' ditolak. Pesanan dibatalkan, slot dilepas, dan penyewa diberi tahu.');
    }
} catch (TransisiTidakSah $e) {
    flash('gagal', $e->getMessage());
} catch (Throwable $e) {
    flash('gagal', 'Gagal memproses verifikasi. Coba lagi.');
}

redirect('admin/verifikasi.php');
