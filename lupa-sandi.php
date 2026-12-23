<?php
/**
 * B2 langkah 4 — Lupa kata sandi (REQ-1.4, «extend» Login).
 * Versi PHP murni tanpa SMTP: tautan reset ditulis ke logs/reset-sandi.log,
 * meniru perilaku MAIL_MAILER=log di Laragon. Pesan selalu sama, baik email
 * terdaftar maupun tidak, supaya daftar akun tidak bisa ditebak.
 */
require_once __DIR__ . '/includes/auth.php';

if (auth_check()) {
    redirect(halaman_awal(auth_user()));
}

$sukses = false;

if (is_post()) {
    csrf_verify();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $sukses = true; // pesan sama untuk semua kasus

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            $token = bin2hex(random_bytes(32));
            db()->prepare('REPLACE INTO password_reset_tokens (email, token, created_at) VALUES (?, ?, ?)')
                ->execute([$email, hash('sha256', $token), date('Y-m-d H:i:s')]);

            $dirLog = __DIR__ . '/logs';
            if (!is_dir($dirLog)) {
                mkdir($dirLog, 0775, true);
            }
            $tautan = url('atur-ulang-sandi.php?token=' . $token . '&email=' . urlencode($email));
            $baris = '[' . date('Y-m-d H:i:s') . "] Permintaan reset sandi untuk {$email}\n  Tautan (berlaku 60 menit): {$tautan}\n\n";
            file_put_contents($dirLog . '/reset-sandi.log', $baris, FILE_APPEND | LOCK_EX);
        }
    }
}

$judulHalaman = 'Lupa Kata Sandi';
require __DIR__ . '/includes/partials/head.php';
?>

<div class="kartu-auth kartu-sempit">
  <div class="sisi-form">
    <h1>Lupa Kata Sandi</h1>

    <?php if ($sukses): ?>
      <div class="kotak-sukses">
        <p>Jika email tersebut terdaftar, tautan atur ulang sudah dibuat dan berlaku 60 menit.</p>
        <p class="catatan-kecil">Mode lokal: buka file <code>logs/reset-sandi.log</code> di folder aplikasi untuk melihat tautannya (meniru MAIL_MAILER=log).</p>
        <a class="tombol tombol-utama" href="<?= url('masuk.php') ?>">Kembali ke halaman masuk</a>
      </div>
    <?php else: ?>
      <p class="subjudul">Masukkan email akunmu. Kami buatkan tautan untuk mengatur ulang sandi.</p>
      <form method="post" action="<?= url('lupa-sandi.php') ?>">
        <?= csrf_field() ?>
        <div class="medan">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= old('email') ?>" required>
        </div>
        <button class="tombol tombol-utama tombol-penuh" type="submit">Kirim Tautan Reset</button>
      </form>
      <div class="tautan-bawah">
        <a href="<?= url('masuk.php') ?>">Kembali ke masuk</a>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/partials/foot.php'; ?>
