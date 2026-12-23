<?php
/**
 * BookingService — satu tempat untuk aturan bisnis (bagian 6 panduan):
 * membuat booking tanpa bentrok, membatalkan, verifikasi, pembangkit jadwal,
 * dan pembatalan otomatis. Semua operasi penting memakai transaksi + kunci baris.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

class SlotTidakTersedia extends Exception {}
class TransisiTidakSah   extends Exception {}

/** Kunci baris saat transaksi (MySQL). SQLite dipakai hanya untuk uji dan tidak mendukung sintaks ini. */
function lock_clause(): string
{
    return db_driver() === 'mysql' ? 'FOR UPDATE' : '';
}

/** Apakah slot masih bisa dipesan: tersedia dan waktu mulainya belum lewat (scope bisaDipesan). */
function jadwal_bisa_dipesan(array $jadwal): bool
{
    return $jadwal['status'] === 'tersedia'
        && strtotime($jadwal['tanggal'] . ' ' . $jadwal['jam_mulai']) > time();
}

/** Ambil satu jadwal berserta lapangannya. */
function jadwal_dengan_lapangan(int $jadwalId): ?array
{
    $st = db()->prepare(
        'SELECT j.*, l.nama AS lapangan_nama, l.slug AS lapangan_slug, l.harga_sewa, l.lokasi,
                l.fasilitas, l.foto, l.jam_buka, l.jam_tutup
         FROM jadwals j JOIN lapangans l ON l.id = j.lapangan_id
         WHERE j.id = ?'
    );
    $st->execute([$jadwalId]);
    return $st->fetch() ?: null;
}

/**
 * B4 langkah 3: buat booking di dalam transaksi dengan mengunci baris slot.
 * Pengecekan ulang di sini yang menentukan — bukan pengecekan di halaman ringkasan.
 */
function buat_booking(int $penyewaId, int $jadwalId): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM jadwals WHERE id = ? ' . lock_clause());
        $st->execute([$jadwalId]);
        $jadwal = $st->fetch();

        if (!$jadwal || $jadwal['status'] !== 'tersedia' || strtotime($jadwal['tanggal'] . ' ' . $jadwal['jam_mulai']) <= time()) {
            throw new SlotTidakTersedia();
        }

        $st = $pdo->prepare('SELECT harga_sewa FROM lapangans WHERE id = ?');
        $st->execute([$jadwal['lapangan_id']]);
        $harga = (int) $st->fetchColumn();

        // slot 1 jam: total = harga_sewa lapangan saat dipesan
        $pdo->prepare("UPDATE jadwals SET status = 'terpesan' WHERE id = ?")->execute([$jadwalId]);

        // batas bayar = min(now + 24 jam, jam mulai main) — slot yang dipesan
        // sejam sebelum main tidak tertahan sehari penuh
        $kedaluwarsa = min(
            time() + (int) config('app.batas_bayar_jam') * 3600,
            strtotime($jadwal['tanggal'] . ' ' . $jadwal['jam_mulai'])
        );

        $st = $pdo->prepare(
            "INSERT INTO bookings (user_id, jadwal_id, total_biaya, status, kedaluwarsa_pada)
             VALUES (?, ?, ?, 'menunggu_pembayaran', ?)"
        );
        $st->execute([$penyewaId, $jadwalId, $harga, date('Y-m-d H:i:s', $kedaluwarsa)]);
        $bookingId = (int) $pdo->lastInsertId();

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        if ($e instanceof SlotTidakTersedia) {
            throw $e;
        }
        throw new RuntimeException('Gagal menyimpan pesanan.', 0, $e);
    }

    // Notifikasi (REQ-3.4) di luar transaksi: gagal kirim tidak membatalkan pesanan
    $info = jadwal_dengan_lapangan($jadwalId);
    kirim_notifikasi(
        $penyewaId,
        'Booking ' . kode_booking($bookingId) . ' dibuat',
        'Pesanan ' . $info['lapangan_nama'] . ' pada ' . tgl_id($info['tanggal']) . ' jam '
        . jam_id($info['jam_mulai']) . ' dibuat. Unggah bukti pembayaran sebelum '
        . date('d M Y H:i', $kedaluwarsa) . '.'
    );

    return ['id' => $bookingId, 'kedaluwarsa' => $kedaluwarsa];
}

/**
 * B6 langkah 2: batalkan pesanan. Dipakai tiga pihak dengan alasan berbeda:
 * penyewa, sistem (lewat batas bayar), dan admin saat menolak bukti.
 * Setiap transisi ke dibatalkan WAJIB melepas slot dalam transaksi yang sama.
 */
function batalkan_booking(int $bookingId, string $alasan): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM bookings WHERE id = ? ' . lock_clause());
        $st->execute([$bookingId]);
        $booking = $st->fetch();

        if (!$booking) {
            throw new TransisiTidakSah('Pesanan tidak ditemukan.');
        }
        // Pesanan yang sudah terkonfirmasi tidak dapat dibatalkan (cabang pembatalanDitolak)
        if (!in_array($booking['status'], ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
            throw new TransisiTidakSah('Pesanan yang sudah terkonfirmasi tidak dapat dibatalkan.');
        }

        $pdo->prepare(
            "UPDATE bookings SET status = 'dibatalkan', alasan_batal = ?, kedaluwarsa_pada = NULL WHERE id = ?"
        )->execute([$alasan, $bookingId]);
        $pdo->prepare("UPDATE jadwals SET status = 'tersedia' WHERE id = ?")
            ->execute([$booking['jadwal_id']]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * B8: verifikasi pembayaran oleh admin. terima → terkonfirmasi; tolak → dibatalkan + slot dilepas.
 * Pengecekan status di dalam kunci mencegah dua admin menekan tombol pada pesanan yang sama.
 */
function verifikasi_booking(int $bookingId, string $aksi, int $adminId, ?string $alasan = null): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM bookings WHERE id = ? ' . lock_clause());
        $st->execute([$bookingId]);
        $booking = $st->fetch();

        if (!$booking) {
            throw new TransisiTidakSah('Pesanan tidak ditemukan.');
        }
        if ($booking['status'] !== 'menunggu_verifikasi') {
            throw new TransisiTidakSah('Pesanan ini sudah diverifikasi.');
        }

        if ($aksi === 'terima') {
            $pdo->prepare("UPDATE bookings SET status = 'terkonfirmasi' WHERE id = ?")->execute([$bookingId]);
            $pdo->prepare(
                "UPDATE pembayarans SET status_verifikasi = 'diterima', admin_id = ?, tanggal_verifikasi = ? WHERE booking_id = ?"
            )->execute([$adminId, date('Y-m-d H:i:s'), $bookingId]);
            $hasil = 'terkonfirmasi';
        } else {
            $pdo->prepare(
                "UPDATE bookings SET status = 'dibatalkan', alasan_batal = ?, kedaluwarsa_pada = NULL WHERE id = ?"
            )->execute(['Bukti pembayaran ditolak: ' . $alasan, $bookingId]);
            $pdo->prepare(
                "UPDATE pembayarans SET status_verifikasi = 'ditolak', admin_id = ?, tanggal_verifikasi = ? WHERE booking_id = ?"
            )->execute([$adminId, date('Y-m-d H:i:s'), $bookingId]);
            $pdo->prepare("UPDATE jadwals SET status = 'tersedia' WHERE id = ?")
                ->execute([$booking['jadwal_id']]);
            $hasil = 'dibatalkan';
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    // REQ-7.3: notifikasi hasil verifikasi ke penyewa
    $info = info_booking_lengkap($bookingId);
    if ($hasil === 'terkonfirmasi') {
        kirim_notifikasi(
            (int) $info['user_id'],
            'Booking ' . kode_booking($bookingId) . ' terkonfirmasi',
            'Pembayaran untuk ' . $info['lapangan_nama'] . ' telah diverifikasi. Selamat bermain pada '
            . tgl_id($info['tanggal']) . ' jam ' . jam_id($info['jam_mulai']) . '–' . jam_id($info['jam_selesai']) . '.'
        );
    } else {
        kirim_notifikasi(
            (int) $info['user_id'],
            'Booking ' . kode_booking($bookingId) . ' dibatalkan',
            'Bukti pembayaran ditolak: ' . $alasan . ' Slot dilepas dan dapat dipesan ulang.'
        );
    }

    return ['status' => $hasil];
}

/** Data booking + slot + lapangan + penyewa untuk tampilan. */
function info_booking_lengkap(int $bookingId): ?array
{
    $st = db()->prepare(
        'SELECT b.*, u.nama AS penyewa_nama, u.email AS penyewa_email, u.no_hp AS penyewa_hp,
                j.tanggal, j.jam_mulai, j.jam_selesai, j.status AS status_slot,
                l.nama AS lapangan_nama, l.lokasi, l.harga_sewa, l.foto, l.slug AS lapangan_slug
         FROM bookings b
         JOIN users u    ON u.id = b.user_id
         JOIN jadwals j  ON j.id = b.jadwal_id
         JOIN lapangans l ON l.id = j.lapangan_id
         WHERE b.id = ?'
    );
    $st->execute([$bookingId]);
    return $st->fetch() ?: null;
}

// ------------------------------------------------------------------ PembangkitJadwal

/**
 * B7 langkah 3: bangkitkan slot per 1 jam dari jam buka/tutup sampai H+14.
 * Idempoten: slot yang sudah ada tidak dibuat ulang (firstOrCreate + unique key).
 * Mengembalikan jumlah slot baru yang dibuat.
 */
function buat_jadwal_lapangan(array $lapangan): int
{
    $hariKeDepan = (int) config('app.hari_ke_depan');
    $durasi      = (int) config('app.durasi_slot_jam');
    $dibuat      = 0;
    $pdo = db();

    for ($d = 0; $d <= $hariKeDepan; $d++) {
        $tanggal = date('Y-m-d', strtotime("+$d day"));

        $jam = strtotime($lapangan['jam_buka']);
        $tutup = strtotime($lapangan['jam_tutup']);

        while (strtotime('+' . $durasi . ' hour', $jam) <= $tutup) {
            $jamMulai   = date('H:i:s', $jam);
            $jamSelesai = date('H:i:s', strtotime('+' . $durasi . ' hour', $jam));

            // firstOrCreate: cek dulu, sisakan unique key untuk lomba kondisi
            $st = $pdo->prepare('SELECT id FROM jadwals WHERE lapangan_id = ? AND tanggal = ? AND jam_mulai = ?');
            $st->execute([$lapangan['id'], $tanggal, $jamMulai]);
            if (!$st->fetch()) {
                try {
                    $ins = $pdo->prepare(
                        "INSERT INTO jadwals (lapangan_id, tanggal, jam_mulai, jam_selesai, status)
                         VALUES (?, ?, ?, ?, 'tersedia')"
                    );
                    $ins->execute([$lapangan['id'], $tanggal, $jamMulai, $jamSelesai]);
                    $dibuat++;
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') { // 23000 = duplikat: slot sudah dibuat proses lain
                        throw $e;
                    }
                }
            }
            $jam = strtotime('+' . $durasi . ' hour', $jam);
        }
    }

    return $dibuat;
}

/**
 * B7 langkah 4: setelah jam operasional diubah, hanya slot masa depan berstatus
 * tersedia yang dihapus/ditambah. Slot terpesan tidak disentuh.
 */
function regenerasi_jadwal_setelah_edit(array $lapangan): void
{
    $pdo = db();
    $today = date('Y-m-d');

    // 1) slot masa depan tersedia di luar jam operasional baru:
    //    - tanpa rujukan pesanan  -> dihapus
    //    - masih dirujuk pesanan lama (yang sudah batal/dilepas) -> cukup ditutup,
    //      barisnya dipertahankan agar relasi bookings -> jadwals tetap utuh
    $pdo->prepare(
        "DELETE FROM jadwals
         WHERE lapangan_id = ? AND status = 'tersedia' AND tanggal >= ?
           AND id NOT IN (SELECT jadwal_id FROM bookings)
           AND (jam_mulai < ? OR jam_selesai > ?)"
    )->execute([$lapangan['id'], $today, $lapangan['jam_buka'], $lapangan['jam_tutup']]);

    $pdo->prepare(
        "UPDATE jadwals SET status = 'ditutup'
         WHERE lapangan_id = ? AND status = 'tersedia' AND tanggal >= ?
           AND id IN (SELECT jadwal_id FROM bookings)
           AND (jam_mulai < ? OR jam_selesai > ?)"
    )->execute([$lapangan['id'], $today, $lapangan['jam_buka'], $lapangan['jam_tutup']]);

    // 2) tambahkan slot baru yang kurang
    buat_jadwal_lapangan($lapangan);
}

/** B7 langkah 5: lapangan tidak boleh dihapus bila masih punya pesanan aktif hari ini atau setelahnya. */
function lapangan_ada_pesanan_aktif(int $lapanganId): bool
{
    $st = db()->prepare(
        "SELECT COUNT(*) FROM bookings b JOIN jadwals j ON j.id = b.jadwal_id
         WHERE j.lapangan_id = ? AND j.tanggal >= ?
           AND b.status IN ('menunggu_pembayaran', 'menunggu_verifikasi', 'terkonfirmasi')"
    );
    $st->execute([$lapanganId, date('Y-m-d')]);
    return (int) $st->fetchColumn() > 0;
}

/** B6 langkah 3: batal otomatis — pesanan menunggu_pembayaran yang melewati batas. */
function jalankan_batal_otomatis(): int
{
    $st = db()->prepare(
        'SELECT id FROM bookings WHERE status = ? AND kedaluwarsa_pada IS NOT NULL AND kedaluwarsa_pada < ?'
    );
    $st->execute(['menunggu_pembayaran', date('Y-m-d H:i:s')]);
    $n = 0;
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) {
        try {
            batalkan_booking((int) $id, 'Melewati batas pembayaran');
            $info = info_booking_lengkap((int) $id);
            kirim_notifikasi(
                (int) $info['user_id'],
                'Booking ' . kode_booking((int) $id) . ' dibatalkan otomatis',
                'Bukti pembayaran tidak diunggah sebelum batas waktu, sehingga pesanan '
                . $info['lapangan_nama'] . ' pada ' . tgl_id($info['tanggal']) . ' dibatalkan.'
            );
            $n++;
        } catch (Throwable $e) {
            // pesanan mungkin sudah diubah pengguna; lanjutkan ke berikutnya
        }
    }
    return $n;
}

// ------------------------------------------------------------------ BookingPolicy

/** Policy (bagian 5): penyewa hanya boleh membuka pesanannya sendiri. */
function policy_lihat_booking(array $user, array $booking): bool
{
    return (int) $booking['user_id'] === (int) $user['id'];
}

function policy_unggah_bukti(array $user, array $booking): bool
{
    return (int) $booking['user_id'] === (int) $user['id'] && $booking['status'] === 'menunggu_pembayaran';
}

function policy_batalkan(array $user, array $booking): bool
{
    return (int) $booking['user_id'] === (int) $user['id']
        && in_array($booking['status'], ['menunggu_pembayaran', 'menunggu_verifikasi'], true);
}
