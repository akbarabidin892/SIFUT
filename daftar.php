<?php
/**
 * B1 Registrasi: nama, email (wajib & unik), nomor HP (opsional), kata sandi.
 * Role selalu penyewa — tidak pernah dibaca dari input form.
 */
require_once __DIR__ . '/includes/auth.php';

if (auth_check()) {
    redirect(halaman_awal(auth_user()));
}

$errors = [];

if (is_post()) {
    csrf_verify();

    $data = [
        'nama'            => trim($_POST['nama'] ?? ''),
        'email'           => strtolower(trim($_POST['email'] ?? '')),
        'no_hp'           => trim($_POST['no_hp'] ?? ''),
        'password'        => $_POST['password'] ?? '',
        'konfirmasi_sandi'=> $_POST['konfirmasi_sandi'] ?? '',
    ];

    // validasi sesuai DaftarRequest (REQ-1.2)
    if ($data['nama'] === '' || mb_strlen($data['nama']) > 100) {
        $errors['nama'] = 'Nama wajib diisi, maksimal 100 karakter.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 150) {
        $errors['email'] = 'Format email tidak valid (maksimal 150 karakter).';
    }
    if ($data['no_hp'] !== '') {
        $data['no_hp'] = normalisasi_no_hp($data['no_hp']);
        if (!preg_match('/^628[0-9]{8,11}$/', $data['no_hp'])) {
            $errors['no_hp'] = 'Nomor HP Indonesia, misalnya 0812xxxxxxx.';
        }
    }
    if (strlen($data['password']) < 8) {
        $errors['password'] = 'Kata sandi minimal 8 karakter.';
    }
    if ($data['password'] !== $data['konfirmasi_sandi']) {
        $errors['konfirmasi_sandi'] = 'Konfirmasi kata sandi tidak sama.';
    }

    // keunikan email dan nomor HP
    if (!isset($errors['email'])) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$data['email']]);
        if ($st->fetch()) {
            $errors['email'] = 'Email sudah terdaftar. Gunakan email lain atau masuk.';
        }
    }
    if (!isset($errors['no_hp']) && $data['no_hp'] !== '') {
        $st = db()->prepare('SELECT id FROM users WHERE no_hp = ?');
        $st->execute([$data['no_hp']]);
        if ($st->fetch()) {
            $errors['no_hp'] = 'Nomor HP sudah terdaftar.';
        }
    }

    if (!$errors) {
        $st = db()->prepare(
            'INSERT INTO users (nama, email, no_hp, password, role) VALUES (?, ?, ?, ?, "penyewa")'
        );
        $st->execute([
            $data['nama'],
            $data['email'],
            $data['no_hp'] !== '' ? $data['no_hp'] : null,
            password_hash($data['password'], PASSWORD_DEFAULT),
        ]);

        flash('berhasil', 'Akun dibuat. Silakan masuk.');
        redirect('masuk.php');
    }

    simpan_old($data);
}

$judulHalaman = 'Daftar Akun';
require __DIR__ . '/includes/partials/head.php';
?>

<div class="kartu-auth kartu-auth-lebar">
  <div class="sisi-illustrasi">
    <div class="garis-lapangan"></div>
    <h2>Satu akun,<br>semua lapangan.</h2>
    <p>Bandingkan harga, cek slot kosong, dan simpan riwayat bermainmu.</p>
  </div>
  <div class="sisi-form">
    <h1>Daftar Akun</h1>
    <p class="subjudul">Gratis, hanya butuh satu menit.</p>

    <form method="post" action="<?= url('daftar.php') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="medan <?= isset($errors['nama']) ? 'medan-salah' : '' ?>">
        <label for="nama">Nama lengkap</label>
        <input type="text" id="nama" name="nama" value="<?= old('nama') ?>" maxlength="100" required>
        <?php if (isset($errors['nama'])): ?><p class="pesan-salah"><?= e($errors['nama']) ?></p><?php endif; ?>
      </div>
      <div class="medan <?= isset($errors['email']) ? 'medan-salah' : '' ?>">
        <label for="email">Email <span class="wajib">wajib</span></label>
        <input type="email" id="email" name="email" value="<?= old('email') ?>" maxlength="150" required>
        <?php if (isset($errors['email'])): ?><p class="pesan-salah"><?= e($errors['email']) ?></p><?php endif; ?>
      </div>
      <div class="medan <?= isset($errors['no_hp']) ? 'medan-salah' : '' ?>">
        <label for="no_hp">Nomor HP <span class="opsional">opsional</span></label>
        <input type="text" id="no_hp" name="no_hp" value="<?= old('no_hp') ?>" inputmode="tel" placeholder="0812xxxxxxx">
        <?php if (isset($errors['no_hp'])): ?><p class="pesan-salah"><?= e($errors['no_hp']) ?></p><?php endif; ?>
      </div>
      <div class="baris-medan">
        <div class="medan <?= isset($errors['password']) ? 'medan-salah' : '' ?>">
          <label for="password">Kata sandi</label>
          <input type="password" id="password" name="password" minlength="8" required>
          <?php if (isset($errors['password'])): ?><p class="pesan-salah"><?= e($errors['password']) ?></p><?php endif; ?>
        </div>
        <div class="medan <?= isset($errors['konfirmasi_sandi']) ? 'medan-salah' : '' ?>">
          <label for="konfirmasi_sandi">Ulangi sandi</label>
          <input type="password" id="konfirmasi_sandi" name="konfirmasi_sandi" minlength="8" required>
          <?php if (isset($errors['konfirmasi_sandi'])): ?><p class="pesan-salah"><?= e($errors['konfirmasi_sandi']) ?></p><?php endif; ?>
        </div>
      </div>
      <button class="tombol tombol-utama tombol-penuh" type="submit">Buat Akun</button>
    </form>

    <div class="tautan-bawah">
      <a href="<?= url('masuk.php') ?>">Sudah punya akun? <strong>Masuk</strong></a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/partials/foot.php'; ?>
