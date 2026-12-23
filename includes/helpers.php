<?php
/**
 * Helper umum SIFUT: escape, URL, flash, CSRF, format, validasi upload.
 */

// ---------------------------------------------------------------- URL & dasar

function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $proyek = str_replace('\\', '/', dirname(__DIR__));
    $root   = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    if ($root && str_starts_with($proyek, rtrim($root, '/'))) {
        $rel = substr($proyek, strlen(rtrim($root, '/')));
        return $base = rtrim('/' . ltrim($rel, '/'), '/');
    }
    return $base = '';
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function e(?string $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function back(string $fallback = ''): never
{
    $tujuan = $_SERVER['HTTP_REFERER'] ?? ($fallback !== '' ? url($fallback) : url('index.php'));
    header('Location: ' . $tujuan);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// ---------------------------------------------------------------- flash & old input

function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan];
}

/** Ambil dan hapus semua flash. */
function flash_ambil(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function simpan_old(array $data): void
{
    unset($data['password'], $data['sandi'], $data['konfirmasi_sandi'], $data['_token']);
    $_SESSION['old'] = $data;
}

function old(string $kunci, string $bawaan = ''): string
{
    return e((string) ($_SESSION['old'][$kunci] ?? $bawaan));
}

function bersihkan_old(): void
{
    unset($_SESSION['old']);
}

/** Cetak notifikasi flash (dipanggil sekali di setiap layout). */
function render_flash(): void
{
    foreach (flash_ambil() as $f) {
        $ikon = ['berhasil' => '✓', 'gagal' => '✕', 'peringatan' => '!'][$f['tipe']] ?? 'ℹ';
        echo '<div class="alert alert-' . e($f['tipe']) . '"><span class="alert-ikon">' . $ikon . '</span>'
            . '<span>' . e($f['pesan']) . '</span></div>';
    }
}

// ---------------------------------------------------------------- CSRF

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
}

/** Wajib dipanggil di awal setiap handler POST. Matikan request bila token salah. */
function csrf_verify(): void
{
    $token = $_POST['_token'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        echo 'Sesi berakhir. Muat ulang halaman dan coba lagi.';
        exit;
    }
}

// ---------------------------------------------------------------- format

function rupiah(int|float $angka): string
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

function kode_booking(int|string $id): string
{
    return 'BK' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

function jam_id(string $waktu): string
{
    return substr($waktu, 0, 5); // '19:00:00' -> '19:00'
}

function tgl_id(string $tanggal, bool $denganHari = true): string
{
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts    = strtotime($tanggal);
    if ($ts === false) {
        return $tanggal;
    }
    $teks = (int) date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    return $denganHari ? $hari[(int) date('w', $ts)] . ', ' . $teks : $teks;
}

/** Label + kelas CSS untuk status booking / slot / pembayaran. */
function status_label(string $status): array
{
    $peta = [
        'menunggu_pembayaran' => ['Menunggu Pembayaran', 'b-kuning'],
        'menunggu_verifikasi' => ['Menunggu Verifikasi', 'b-biru'],
        'terkonfirmasi'       => ['Terkonfirmasi', 'b-hijau'],
        'selesai'             => ['Selesai', 'b-abu'],
        'dibatalkan'          => ['Dibatalkan', 'b-merah'],
        'tersedia'            => ['Tersedia', 'b-hijau'],
        'terpesan'            => ['Terpesan', 'b-merah'],
        'ditutup'             => ['Ditutup', 'b-abu'],
        'menunggu'            => ['Menunggu', 'b-kuning'],
        'diterima'            => ['Diterima', 'b-hijau'],
        'ditolak'             => ['Ditolak', 'b-merah'],
    ];
    return $peta[$status] ?? [ucwords(str_replace('_', ' ', $status)), 'b-abu'];
}

function badge_status(string $status): string
{
    [$label, $kelas] = status_label($status);
    return '<span class="badge ' . $kelas . '">' . e($label) . '</span>';
}

// ---------------------------------------------------------------- aturan bisnis kecil

/** Normalisasi nomor HP: 0812... atau +62812... menjadi 62812... (B1). */
function normalisasi_no_hp(string $nilai): string
{
    $angka = preg_replace('/\D/', '', $nilai);
    return str_starts_with($angka, '0') ? '62' . substr($angka, 1) : $angka;
}

function buat_slug(string $teks): string
{
    $slug = strtolower(trim($teks));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

/** Status yang ditampilkan: terkonfirmasi yang waktunya sudah lewat berlabel Selesai (bagian 7). */
function status_tampil(array $booking, array $jadwal): string
{
    if ($booking['status'] === 'terkonfirmasi'
        && strtotime($jadwal['tanggal'] . ' ' . $jadwal['jam_selesai']) < time()) {
        return 'selesai';
    }
    return $booking['status'];
}

// ---------------------------------------------------------------- pagination

/**
 * @return array{rows: array, total: int, halaman: int, total_halaman: int}
 */
function paginate(string $sqlHitung, array $paramsHitung, string $sqlData, array $paramsData, int $perHalaman, string $paramHalaman = 'halaman'): array
{
    $st = db()->prepare($sqlHitung);
    $st->execute($paramsHitung);
    $total        = (int) $st->fetchColumn();
    $totalHalaman = max(1, (int) ceil($total / $perHalaman));
    $halaman      = max(1, min($totalHalaman, (int) ($_GET[$paramHalaman] ?? 1)));

    $st = db()->prepare($sqlData . " LIMIT {$perHalaman} OFFSET " . (($halaman - 1) * $perHalaman));
    $st->execute($paramsData);

    return ['rows' => $st->fetchAll(), 'total' => $total, 'halaman' => $halaman, 'total_halaman' => $totalHalaman];
}

/** Tautan pagination yang mempertahankan query string lain. */
function tautan_paginasi(int $halaman, int $totalHalaman): string
{
    if ($totalHalaman <= 1) {
        return '';
    }
    $qs = $_GET;
    $html = '<nav class="paginasi">';
    for ($i = 1; $i <= $totalHalaman; $i++) {
        if ($totalHalaman > 9 && abs($i - $halaman) > 2 && $i !== 1 && $i !== $totalHalaman) {
            if (abs($i - $halaman) === 3) {
                $html .= '<span class="paginasi-titik">…</span>';
            }
            continue;
        }
        $qs['halaman'] = $i;
        $aktif = $i === $halaman ? ' aktif' : '';
        $html .= '<a class="paginasi-link' . $aktif . '" href="?' . e(http_build_query($qs)) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

// ---------------------------------------------------------------- upload gambar

/** Kembalikan pesan error bila file tidak valid, atau null bila valid. */
function validasi_upload_gambar(?array $file, int $maksMb, array $ekstensiOk = ['jpg', 'jpeg', 'png', 'webp']): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return 'File bukti belum dipilih.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Upload gagal. Coba file lain.';
    }
    if ($file['size'] > $maksMb * 1024 * 1024) {
        return "Ukuran file maksimal {$maksMb} MB.";
    }
    $info   = @getimagesize($file['tmp_name']);
    $ekst   = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if ($info === false || !in_array($ekst, $ekstensiOk, true)) {
        return 'Harus berupa gambar ' . strtoupper(implode('/', $ekstensiOk)) . '.';
    }
    return null;
}

/** Simpan gambar ke uploads/<folder>/ dan kembalikan path relatif terhadap folder uploads/. */
function simpan_upload_gambar(array $file, string $folder): string
{
    $dir = dirname(__DIR__) . '/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $ekst = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    $nama = $folder . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ekst;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $nama)) {
        throw new RuntimeException('Gagal menyimpan file.');
    }
    return $folder . '/' . $nama;
}

// ---------------------------------------------------------------- error page

function abort_page(int $kode, string $judul, string $pesan): never
{
    http_response_code($kode);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($judul) . ' — SIFUT</title>'
        . '<link rel="stylesheet" href="' . url('assets/css/style.css') . '"></head>'
        . '<body class="halaman-error"><main class="kartu-error">'
        . '<p class="kode-error">' . $kode . '</p>'
        . '<h1>' . e($judul) . '</h1><p>' . e($pesan) . '</p>'
        . '<a class="tombol" href="' . url('index.php') . '">Kembali ke beranda</a>'
        . '</main></body></html>';
    exit;
}
