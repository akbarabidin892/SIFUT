<?php
/**
 * B5 langkah 3 — Terima unggahan bukti pembayaran (REQ-4.2, REQ-4.3).
 * Berkas disimpan di uploads/bukti (privat, dilindungi .htaccess) karena
 * memuat data rekening orang — tidak pernah di folder publik.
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
if (!policy_unggah_bukti(auth_user(), $booking)) {
    abort_page(403, 'Akses ditolak', 'Bukti hanya bisa diunggah untuk pesananmu sendiri yang masih menunggu pembayaran.');
}

// BuktiBayarRequest: gambar JPG/PNG/WebP maksimal 2 MB
$pesanSalah = validasi_upload_gambar($_FILES['bukti'] ?? null, 2);
if ($pesanSalah) {
    flash('gagal', $pesanSalah);
    redirect('riwayat-detail.php?id=' . $bookingId);
}

try {
    $path = simpan_upload_gambar($_FILES['bukti'], 'bukti');
} catch (RuntimeException $e) {
    flash('gagal', 'Gagal menyimpan berkas. Coba lagi.');
    redirect('riwayat-detail.php?id=' . $bookingId);
}

$pdo = db();
$pdo->beginTransaction();
try {
    $st = $pdo->prepare('SELECT * FROM bookings WHERE id = ? ' . lock_clause());
    $st->execute([$bookingId]);
    $b = $st->fetch();

    // pesanan mungkin berubah sejak form dibuka (contoh: dibatalkan otomatis)
    if (!$b || $b['status'] !== 'menunggu_pembayaran') {
        throw new TransisiTidakSah('Pesanan ini sudah tidak menunggu pembayaran.');
    }

    $ada = $pdo->prepare('SELECT * FROM pembayarans WHERE booking_id = ?');
    $ada->execute([$bookingId]);
    $lama = $ada->fetch();
    if ($lama) {
        $pdo->prepare(
            "UPDATE pembayarans SET metode = 'transfer_bank', bukti_transfer = ?, status_verifikasi = 'menunggu' WHERE booking_id = ?"
        )->execute([$path, $bookingId]);
    } else {
        $pdo->prepare(
            "INSERT INTO pembayarans (booking_id, metode, bukti_transfer, status_verifikasi) VALUES (?, 'transfer_bank', ?, 'menunggu')"
        )->execute([$bookingId, $path]);
    }

    // REQ-4.3: status menjadi menunggu_verifikasi, batas bayar dilepas
    $pdo->prepare("UPDATE bookings SET status = 'menunggu_verifikasi', kedaluwarsa_pada = NULL WHERE id = ?")
        ->execute([$bookingId]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    flash('gagal', $e instanceof TransisiTidakSah ? $e->getMessage() : 'Gagal menyimpan bukti. Coba lagi.');
    redirect('riwayat-detail.php?id=' . $bookingId);
}

// bukti lama digantikan: hapus berkas yang tidak terpakai
if (!empty($lama) && $lama['bukti_transfer'] !== $path && is_file(__DIR__ . '/uploads/' . $lama['bukti_transfer'])) {
    @unlink(__DIR__ . '/uploads/' . $lama['bukti_transfer']);
}

flash('berhasil', 'Bukti terkirim. Menunggu verifikasi pengelola.');
redirect('riwayat-detail.php?id=' . $bookingId);
