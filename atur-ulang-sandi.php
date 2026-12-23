<?php
/** Atur ulang kata sandi dengan token dari logs/reset-sandi.log. Berlaku 60 menit dan sekali pakai. */
require_once __DIR__ . '/includes/auth.php';

if (auth_check()) {
    redirect(halaman_awal(auth_user()));
}

$token   = $_GET['token'] ?? '';
$email   = $_GET['email'] ?? '';
$sah     = false;
$errors  = [];

if ($token !== '' && $email !== '') {
    $st = db()->prepare('SELECT * FROM password_reset_tokens WHERE email = ?');
    $st->execute([strtolower(trim($email))]);
    $baris = $st->fetch();
    if ($baris
        && hash_equals($baris['token'], hash('sha256', $token))
        && strtotime($baris['created_at']) + 3600 > time()) {
        $sah = true;
    }
}

if (is_post() && $sah) {
    csrf_verify();
    $sandi             = $_POST['password'] ?? '';
    $konfirmasi        = $_POST['konfirmasi_sandi'] ?? '';

    if (strlen($sandi) < 8) {
        $errors['password'] = 'Kata sandi minimal 8 karakter.';
    } elseif ($sandi !== $konfirmasi) {
        $errors['konfirmasi_sandi'] = 'Konfirmasi kata sandi tidak sama.';
    } else {
        db()->prepare('UPDATE users SET password = ? WHERE email = ?')
            ->execute([password_hash($sandi, PASSWORD_DEFAULT), $email]);
        db()->prepare('DELETE FROM password_reset_tokens WHERE email = ?')->execute([$email]);
        flash('berhasil', 'Kata sandi berhasil diatur ulang. Silakan masuk dengan sandi baru.');
        redirect('masuk.php');
    }
}

$judulHalaman = 'Atur Ulang Kata Sandi';
require __DIR__ . '/includes/partials/head.php';
?>

<div class="kartu-auth kartu-sempit">
  <div class="sisi-form">
    <h1>Atur Ulang Kata Sandi</h1>

    <?php if (!$sah): ?>
      <div class="alert alert-gagal"><span class="alert-ikon">✕</span>
        <span>Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru lewat halaman Lupa Kata Sandi.</span>
      </div>
      <div class="tautan-bawah"><a href="<?= url('lupa-sandi.php') ?>">Minta tautan baru</a></div>
    <?php else: ?>
      <p class="subjudul">Buat kata sandi baru untuk <strong><?= e($email) ?></strong>.</p>
      <form method="post" action="<?= url('atur-ulang-sandi.php?token=' . urlencode($token) . '&email=' . urlencode($email)) ?>">
        <?= csrf_field() ?>
        <div class="medan <?= isset($errors['password']) ? 'medan-salah' : '' ?>">
          <label for="password">Kata sandi baru</label>
          <input type="password" id="password" name="password" minlength="8" required>
          <?php if (isset($errors['password'])): ?><p class="pesan-salah"><?= e($errors['password']) ?></p><?php endif; ?>
        </div>
        <div class="medan <?= isset($errors['konfirmasi_sandi']) ? 'medan-salah' : '' ?>">
          <label for="konfirmasi_sandi">Ulangi kata sandi</label>
          <input type="password" id="konfirmasi_sandi" name="konfirmasi_sandi" minlength="8" required>
          <?php if (isset($errors['konfirmasi_sandi'])): ?><p class="pesan-salah"><?= e($errors['konfirmasi_sandi']) ?></p><?php endif; ?>
        </div>
        <button class="tombol tombol-utama tombol-penuh" type="submit">Simpan Sandi Baru</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/partials/foot.php'; ?>
