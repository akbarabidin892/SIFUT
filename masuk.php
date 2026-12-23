<?php
/**
 * B2 Login: email ATAU nomor HP + kata sandi (SRS: login memakai salah satunya).
 * Gagal: pesan umum tanpa memberi tahu mana yang salah. Throttle 5 percobaan/menit.
 */
require_once __DIR__ . '/includes/auth.php';

if (auth_check()) {
    redirect(halaman_awal(auth_user()));
}

$errors = [];

if (is_post()) {
    csrf_verify();

    if (!throttle_login_cek()) {
        $errors['kontak'] = 'Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.';
    } else {
        $kontak = trim($_POST['kontak'] ?? '');
        $sandi  = $_POST['sandi'] ?? '';

        if ($kontak === '' || $sandi === '') {
            $errors['kontak'] = 'Email/nomor HP dan kata sandi wajib diisi.';
        } else {
            // kolom dicari dari bentuk input (B2 langkah 2)
            $kolom = filter_var($kontak, FILTER_VALIDATE_EMAIL) ? 'email' : 'no_hp';
            if ($kolom === 'no_hp') {
                $kontak = normalisasi_no_hp($kontak);
            }

            $st = db()->prepare("SELECT * FROM users WHERE {$kolom} = ?");
            $st->execute([$kontak]);
            $user = $st->fetch();

            if ($user && password_verify($sandi, $user['password'])) {
                login_session($user);
                bersihkan_old();
                $tujuan = $_SESSION['tujuan_setelah_login'] ?? null;
                unset($_SESSION['tujuan_setelah_login']);
                if ($tujuan && str_starts_with($tujuan, base_url() . '/')) {
                    header('Location: ' . $tujuan);
                    exit;
                }
                redirect(halaman_awal($user));
            }

            throttle_login_catat_gagal();
            $errors['kontak'] = 'Email/nomor HP atau kata sandi salah.';
            simpan_old($_POST);
        }
    }
}

$judulHalaman = 'Masuk';
require __DIR__ . '/includes/partials/head.php';
?>

<div class="kartu-auth">
  <div class="sisi-illustrasi">
    <div class="garis-lapangan"></div>
    <h2>Book lapangan<br>futsal favoritmu.</h2>
    <p>Lihat jadwal kosong, pesan slot, unggah bukti transfer — semua online.</p>
  </div>
  <div class="sisi-form">
    <h1>Masuk</h1>
    <p class="subjudul">Gunakan email atau nomor HP yang terdaftar.</p>

    <form method="post" action="<?= url('masuk.php') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="medan <?= isset($errors['kontak']) ? 'medan-salah' : '' ?>">
        <label for="kontak">Email atau nomor HP</label>
        <input type="text" id="kontak" name="kontak" value="<?= old('kontak') ?>" placeholder="nama@email.com atau 62812…" autocomplete="username" required>
        <?php if (isset($errors['kontak'])): ?><p class="pesan-salah"><?= e($errors['kontak']) ?></p><?php endif; ?>
      </div>
      <div class="medan">
        <label for="sandi">Kata sandi</label>
        <input type="password" id="sandi" name="sandi" placeholder="••••••••" autocomplete="current-password" required>
      </div>
      <button class="tombol tombol-utama tombol-penuh" type="submit">Masuk</button>
    </form>

    <div class="tautan-bawah">
      <a href="<?= url('lupa-sandi.php') ?>">Lupa kata sandi?</a>
      <a href="<?= url('daftar.php') ?>">Belum punya akun? <strong>Daftar</strong></a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/partials/foot.php'; ?>
