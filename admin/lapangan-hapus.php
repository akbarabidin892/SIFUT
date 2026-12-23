<?php
/** B7 langkah 5 — Hapus lapangan (soft delete); ditolak bila masih ada pesanan aktif. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/service-booking.php';
require_role('admin');

if (!is_post()) {
    redirect('lapangan.php');
}
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$st = db()->prepare('SELECT * FROM lapangans WHERE id = ? AND deleted_at IS NULL');
$st->execute([$id]);
$lapangan = $st->fetch();

if (!$lapangan) {
    abort_page(404, 'Lapangan tidak ditemukan', 'Lapangan yang dihapus tidak ada.');
}

if (lapangan_ada_pesanan_aktif($id)) {
    flash('gagal', 'Lapangan masih punya pesanan aktif. Batalkan atau selesaikan dulu.');
    redirect('admin/lapangan.php');
}

db()->prepare('UPDATE lapangans SET deleted_at = ? WHERE id = ?')
    ->execute([date('Y-m-d H:i:s'), $id]);

flash('berhasil', 'Lapangan "' . $lapangan['nama'] . '" dihapus. Riwayat pesanan lama tetap utuh.');
redirect('admin/lapangan.php');
