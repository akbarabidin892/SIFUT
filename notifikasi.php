<?php
/**
 * Notifikasi penyewa — pengganti email (REQ-3.4 dan REQ-7.3).
 * Membuka halaman ini menandai semua notifikasi sudah dibaca.
 */
require_once __DIR__ . '/includes/auth.php';
require_role('penyewa');

$user = auth_user();

$st = db()->prepare('SELECT * FROM notifikasis WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50');
$st->execute([(int) $user['id']]);
$notifikasi = $st->fetchAll();

db()->prepare('UPDATE notifikasis SET dibaca_pada = ? WHERE user_id = ? AND dibaca_pada IS NULL')
    ->execute([date('Y-m-d H:i:s'), (int) $user['id']]);

$judulHalaman = 'Notifikasi';
$aktif = 'notifikasi';
require __DIR__ . '/includes/partials/head.php';
?>

<div class="kepala-halaman">
  <div>
    <h1>Notifikasi</h1>
    <p class="subjudul">Pemberitahuan booking, pembayaran, dan hasil verifikasi.</p>
  </div>
</div>

<?php if (!$notifikasi): ?>
  <div class="kotak-kosong">
    <p class="ikon-kosong">🔔</p>
    <p><strong>Belum ada notifikasi.</strong></p>
    <p class="catatan-kecil">Notifikasi muncul saat kamu memesan slot, mengunggah bukti, atau saat pengelola memverifikasi pembayaran.</p>
  </div>
<?php else: ?>
  <div class="daftar-notifikasi">
    <?php foreach ($notifikasi as $n): ?>
      <article class="kartu notifikasi <?= $n['dibaca_pada'] ? 'sudah-dibaca' : 'baru' ?>">
        <div class="notifikasi-kepala">
          <strong><?= e($n['judul']) ?></strong>
          <time><?= e(date('d M Y, H.i', strtotime($n['created_at']))) ?> WIB</time>
        </div>
        <p><?= e($n['pesan']) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/partials/foot.php'; ?>
