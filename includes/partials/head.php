<?php
/**
 * Layout publik/penyewa: <head> + navbar atas.
 * Variabel opsional sebelum include: $judulHalaman, $aktif (nama menu).
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judulHalaman ?? 'SIFUT') ?> — Sistem Informasi Booking Lapangan Futsal</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='7' fill='%230b3d2e'/><text x='16' y='22' font-size='14' font-family='Arial' font-weight='bold' fill='%23c7f464' text-anchor='middle'>SF</text></svg>">
</head>
<body class="tema-publik">
<a class="lewati" href="#isi">Lewati ke konten</a>
<header class="navbar">
  <div class="navbar-dalam">
    <a class="logo" href="<?= url('index.php') ?>">
      <span class="logo-tanda">SF</span>
      <span class="logo-teks">SIFUT<small>Booking Lapangan Futsal</small></span>
    </a>
    <button class="tombol-menu" data-toggle-menu aria-label="Buka menu">☰</button>
    <nav class="menu" id="menu-utama">
      <?php if (auth_check()): $pengguna = auth_user(); ?>
        <?php if ($pengguna['role'] === 'penyewa'): ?>
          <a class="menu-item <?= ($aktif ?? '') === 'lapangan' ? 'aktif' : '' ?>" href="<?= url('lapangan.php') ?>">Daftar Lapangan</a>
          <a class="menu-item <?= ($aktif ?? '') === 'riwayat' ? 'aktif' : '' ?>" href="<?= url('riwayat.php') ?>">Riwayat</a>
          <a class="menu-item ikon-lonceng <?= ($aktif ?? '') === 'notifikasi' ? 'aktif' : '' ?>" href="<?= url('notifikasi.php') ?>" aria-label="Notifikasi">
            🔔
            <?php $belumBaca = notifikasi_belum_baca((int) $pengguna['id']); if ($belumBaca > 0): ?>
              <span class="lonceng-jumlah" data-countdown-nav><?= $belumBaca ?></span>
            <?php endif; ?>
          </a>
        <?php elseif ($pengguna['role'] === 'admin'): ?>
          <a class="menu-item" href="<?= url('admin/index.php') ?>">Panel Admin</a>
        <?php endif; ?>
        <div class="menu-pengguna">
          <span class="nama-pengguna"><?= e($pengguna['nama']) ?></span>
          <form method="post" action="<?= url('keluar.php') ?>"><?= csrf_field() ?>
            <button class="tombol-hantu" type="submit">Keluar</button>
          </form>
        </div>
      <?php else: ?>
        <a class="menu-item" href="<?= url('masuk.php') ?>">Masuk</a>
        <a class="tombol tombol-utama" href="<?= url('daftar.php') ?>">Daftar Akun</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="konten" id="isi">
<?php render_flash(); ?>
