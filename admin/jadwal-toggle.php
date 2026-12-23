<?php
/** B7 langkah 6 — Toggle status slot: tersedia ⇄ ditutup. Slot terpesan ditolak (422). */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if (!is_post()) {
    redirect('jadwal.php');
}
csrf_verify();

$jadwalId = (int) ($_POST['jadwal_id'] ?? 0);
$st = db()->prepare('SELECT * FROM jadwals WHERE id = ?');
$st->execute([$jadwalId]);
$jadwal = $st->fetch();

if (!$jadwal) {
    abort_page(404, 'Slot tidak ditemukan', 'Slot yang dimaksud tidak ada.');
}

if ($jadwal['status'] === 'terpesan') {
    flash('gagal', 'Slot ini sudah dipesan. Batalkan pesanannya dulu.');
} else {
    $baru = $jadwal['status'] === 'tersedia' ? 'ditutup' : 'tersedia';
    db()->prepare('UPDATE jadwals SET status = ? WHERE id = ?')->execute([$baru, $jadwalId]);
    flash('berhasil', 'Slot ' . jam_id($jadwal['jam_mulai']) . '–' . jam_id($jadwal['jam_selesai'])
        . ' pada ' . tgl_id($jadwal['tanggal'], false) . ' kini ' . ($baru === 'tersedia' ? 'tersedia' : 'ditutup') . '.');
}

redirect('admin/jadwal.php?lapangan_id=' . (int) ($_POST['lapangan_id'] ?? $jadwal['lapangan_id'])
    . '&tanggal=' . ($_POST['tanggal'] ?? $jadwal['tanggal']));
