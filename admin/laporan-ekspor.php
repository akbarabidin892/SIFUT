<?php
/** B9 — Ekspor laporan CSV (REQ-8.2). BOM UTF-8 + pemisah ';' agar rapi dibuka Excel lokal Indonesia. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$awal  = $_GET['awal']  ?? date('Y-m-01');
$akhir = $_GET['akhir'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $awal) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $akhir)
    || strtotime($awal) === false || strtotime($akhir) === false || $akhir < $awal) {
    flash('gagal', 'Rentang tanggal tidak valid untuk ekspor.');
    redirect('admin/laporan.php');
}

$st = db()->prepare(
    'SELECT b.*, u.nama AS penyewa_nama, j.tanggal, j.jam_mulai, j.jam_selesai, l.nama AS lapangan_nama
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN jadwals j ON j.id = b.jadwal_id
     JOIN lapangans l ON l.id = j.lapangan_id
     WHERE j.tanggal BETWEEN ? AND ?
     ORDER BY j.tanggal ASC, j.jam_mulai ASC, b.id ASC'
);
$st->execute([$awal, $akhir]);
$baris = $st->fetchAll();

$namaFile = "laporan-{$awal}-{$akhir}.csv";
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

fputcsv($out, ['Kode', 'Tanggal main', 'Jam', 'Lapangan', 'Penyewa', 'Status', 'Total'], ';', '"', '\\');
foreach ($baris as $b) {
    fputcsv($out, [
        kode_booking((int) $b['id']),
        $b['tanggal'],
        jam_id($b['jam_mulai']) . '-' . jam_id($b['jam_selesai']),
        $b['lapangan_nama'],
        $b['penyewa_nama'],
        status_label(status_tampil($b, $b))[0],
        (int) $b['total_biaya'],
    ], ';', '"', '\\');
}
// baris ringkasan pendapatan (hanya terkonfirmasi)
$pendapatan = 0;
$jumlahTerkonfirmasi = 0;
foreach ($baris as $b) {
    if ($b['status'] === 'terkonfirmasi') {
        $pendapatan += (int) $b['total_biaya'];
        $jumlahTerkonfirmasi++;
    }
}
fputcsv($out, [], ';', '"', '\\');
fputcsv($out, ['Pendapatan (terkonfirmasi)', $jumlahTerkonfirmasi . ' pesanan', '', '', '', '', $pendapatan], ';', '"', '\\');

fclose($out);
exit;
