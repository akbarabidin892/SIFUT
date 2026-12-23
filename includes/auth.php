<?php
/**
 * Sesi & otorisasi (meniru middleware 'auth' dan 'role' pada dokumen).
 * Semua halaman memulai dengan: require_once __DIR__ . '/auth.php';
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

session_name('SIFUTSESSID');
session_start();

/** Apakah pengunjung sudah login? */
function auth_check(): bool
{
    return !empty($_SESSION['user_id']);
}

/** Baris pengguna yang sedang login (cache per request). */
function auth_user(): ?array
{
    static $user = false;
    if ($user === false) {
        if (!auth_check()) {
            return $user = null;
        }
        $st = db()->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$_SESSION['user_id']]);
        $user = $st->fetch() ?: null;
    }
    return $user;
}

/** Wajib login; jika belum, lempar ke /masuk (semua fitur penyewa butuh login — bagian 1). */
function require_login(): void
{
    if (!auth_check()) {
        $_SESSION['tujuan_setelah_login'] = $_SERVER['REQUEST_URI'] ?? null;
        flash('peringatan', 'Silakan masuk terlebih dahulu.');
        redirect('masuk.php');
    }
}

/** Wajib berperan tertentu; alias middleware 'role:penyewa' / 'role:admin'. */
function require_role(string $role): void
{
    require_login();
    $user = auth_user();
    if (($user['role'] ?? '') !== $role) {
        abort_page(403, 'Akses ditolak', 'Halaman ini hanya untuk pengguna dengan peran ' . $role . '.');
    }
}

/** Halaman awal per peran: admin → /admin, penyewa → /lapangan (bagian 5). */
function halaman_awal(array $user): string
{
    return $user['role'] === 'admin' ? 'admin/index.php' : 'lapangan.php';
}

/** Simpan sesi login dengan regenerasi ID (B2 langkah 2). */
function login_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['throttle_login']);
}

function keluar_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Batasi percobaan login: 5 kali per menit (meniru throttle:5,1). */
function throttle_login_cek(): bool
{
    $menit = intdiv(time(), 60);
    if (($_SESSION['throttle_login']['menit'] ?? null) === $menit && ($_SESSION['throttle_login']['n'] ?? 0) >= 5) {
        return false;
    }
    return true;
}

function throttle_login_catat_gagal(): void
{
    $menit = intdiv(time(), 60);
    if (($_SESSION['throttle_login']['menit'] ?? null) === $menit) {
        $_SESSION['throttle_login']['n']++;
    } else {
        $_SESSION['throttle_login'] = ['menit' => $menit, 'n' => 1];
    }
}

// ------------------------------------------------------------------ notifikasi (pengganti email)

function kirim_notifikasi(int $userId, string $judul, string $pesan): void
{
    $st = db()->prepare('INSERT INTO notifikasis (user_id, judul, pesan) VALUES (?, ?, ?)');
    $st->execute([$userId, $judul, $pesan]);
}

function notifikasi_belum_baca(int $userId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM notifikasis WHERE user_id = ? AND dibaca_pada IS NULL');
    $st->execute([$userId]);
    return (int) $st->fetchColumn();
}
