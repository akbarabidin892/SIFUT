<?php
/**
 * Menyajikan berkas bukti transfer dari folder privat uploads/bukti.
 * Hanya admin atau pemilik pesanan yang boleh melihat (pengguna lain tidak
 * punya tautan langsung ke berkas — bagian B5 panduan).
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

require_once __DIR__ . '/includes/service-booking.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    abort_page(404, 'Berkas tidak ditemukan', 'Berkas yang diminta tidak ada.');
}

$st = db()->prepare(
    'SELECT p.*, b.user_id FROM pembayarans p JOIN bookings b ON b.id = p.booking_id WHERE p.id = ?'
);
$st->execute([$id]);
$p = $st->fetch();

if (!$p) {
    abort_page(404, 'Berkas tidak ditemukan', 'Berkas yang diminta tidak ada.');
}

$user = auth_user();
if ($user['role'] !== 'admin' && (int) $p['user_id'] !== (int) $user['id']) {
    abort_page(403, 'Akses ditolak', 'Bukti pembayaran hanya dapat dilihat oleh pemilik pesanan atau pengelola.');
}

$path = __DIR__ . '/uploads/' . $p['bukti_transfer'];

// cegah path traversal: pastikan berkas benar-benar di dalam uploads/
$realBasis = realpath(__DIR__ . '/uploads');
$realPath  = realpath($path);
if (!$realPath || !$realBasis || !str_starts_with($realPath, $realBasis . DIRECTORY_SEPARATOR) || !is_file($realPath)) {
    abort_page(404, 'Berkas tidak ditemukan', 'Berkas bukti tidak ada di penyimpanan.');
}

$ekstensi = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));
$tipe = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$ekstensi] ?? 'application/octet-stream';

header('Content-Type: ' . $tipe);
header('Content-Length: ' . filesize($realPath));
header('Cache-Control: private, max-age=3600');
readfile($realPath);
exit;
