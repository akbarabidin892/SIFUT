<?php
/**
 * Koneksi database (meniru bagian db.php dari panduan).
 * MySQL via PDO; SQLite hanya disediakan untuk uji coba cepat tanpa server.
 */

require_once __DIR__ . '/config-loader.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $cfg = config('db');
    $opsi = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Emulasi prepare di sisi klien (nilai tetap di-escape oleh PDO).
        // Native prepare MariaDB/MySQL punya quirk perbandingan DATE/TIME dengan
        // parameter pada UPDATE range — emulasi menghindari kelas bug itu.
        PDO::ATTR_EMULATE_PREPARES   => true,
    ];

    if ($cfg['driver'] === 'sqlite') {
        $pdo = new PDO('sqlite:' . $cfg['sqlite_path'], null, null, $opsi);
        $pdo->exec('PRAGMA foreign_keys = ON');
        return $pdo;
    }

    $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['name']};charset=utf8mb4";
    $pdo = new PDO($dsn, $cfg['user'], $cfg['password'], $opsi);
    // Selaraskan zona waktu sesi MySQL dengan PHP (Asia/Jakarta pada config).
    // Penting: NOW()/CURDATE() pada SQL dan kolom ON UPDATE CURRENT_TIMESTAMP
    // harus senada dengan PHP, kalau tidak slot "sudah lewat" salah baca.
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    return $pdo;
}

/** Driver database yang aktif — dipakai untuk klausa yang beda sintaks (mis. FOR UPDATE). */
function db_driver(): string
{
    return config('db')['driver'];
}
