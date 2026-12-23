<?php
/**
 * Layout admin: <head> + sidebar hijau gelap.
 * Variabel opsional sebelum include: $judulHalaman, $aktif.
 */
$jumlahVerif = (int) db()->query("SELECT COUNT(*) FROM bookings WHERE status = 'menunggu_verifikasi'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judulHalaman ?? 'Admin') ?> — SIFUT</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='7' fill='%230b3d2e'/><text x='16' y='22' font-size='14' font-family='Arial' font-weight='bold' fill='%23c7f464' text-anchor='middle'>SF</text></svg>">
</head>
<body class="tema-admin">
<a class="lewati" href="#isi">Lewati ke konten</a>
<div class="cangkang-admin">
  <aside class="sidebar">
    <a class="logo" href="<?= url('admin/index.php') ?>">
      <span class="logo-tanda">SF</span>
      <span class="logo-teks">SIFUT<small>Panel Pengelola</small></span>
    </a>
    <button class="tombol-menu" data-toggle-menu aria-label="Buka menu">☰</button>
    <nav class="menu-sidebar" id="menu-utama">
      <span class="judul-grup">Menu</span>
      <a class="menu-sidebar-item <?= ($aktif ?? '') === 'beranda' ? 'aktif' : '' ?>" href="<?= url('admin/index.php') ?>">Dashboard</a>
      <a class="menu-sidebar-item <?= ($aktif ?? '') === 'lapangan' ? 'aktif' : '' ?>" href="<?= url('admin/lapangan.php') ?>">Kelola Lapangan</a>
      <a class="menu-sidebar-item <?= ($aktif ?? '') === 'verifikasi' ? 'aktif' : '' ?>" href="<?= url('admin/verifikasi.php') ?>">Verifikasi Pembayaran
        <?php if ($jumlahVerif > 0): ?><span class="lonceng-jumlah"><?= $jumlahVerif ?></span><?php endif; ?>
      </a>
      <a class="menu-sidebar-item <?= ($aktif ?? '') === 'laporan' ? 'aktif' : '' ?>" href="<?= url('admin/laporan.php') ?>">Laporan Transaksi</a>
      <div class="sidebar-bawah">
        <span class="nama-pengguna"><?= e(auth_user()['nama'] ?? 'Admin') ?></span>
        <form method="post" action="<?= url('keluar.php') ?>"><?= csrf_field() ?>
          <button class="tombol-hantu tombol-keluar" type="submit">Keluar</button>
        </form>
      </div>
    </nav>
  </aside>
  <main class="konten-admin" id="isi">
<?php render_flash(); ?>
