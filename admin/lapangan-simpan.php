<?php
/** B7 — Simpan lapangan baru/ubah (REQ-6.1, REQ-6.2) + bangkitkan slot. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/service-booking.php';
require_role('admin');

if (!is_post()) {
    redirect('lapangan.php');
}
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$data = [
    'nama'       => trim($_POST['nama'] ?? ''),
    'harga_sewa' => $_POST['harga_sewa'] ?? '',
    'lokasi'     => trim($_POST['lokasi'] ?? ''),
    'fasilitas'  => trim($_POST['fasilitas'] ?? ''),
    'jam_buka'   => $_POST['jam_buka'] ?? '',
    'jam_tutup'  => $_POST['jam_tutup'] ?? '',
];

$errors = [];

// LapanganRequest (B7 langkah 2)
if ($data['nama'] === '' || mb_strlen($data['nama']) > 100) {
    $errors['nama'] = 'Nama wajib diisi, maksimal 100 karakter.';
}
if (!ctype_digit((string) $data['harga_sewa']) || (int) $data['harga_sewa'] < 10000 || (int) $data['harga_sewa'] > 2000000) {
    $errors['harga_sewa'] = 'Harga sewa antara Rp10.000 dan Rp2.000.000.';
}
if ($data['lokasi'] === '' || mb_strlen($data['lokasi']) > 200) {
    $errors['lokasi'] = 'Lokasi wajib diisi, maksimal 200 karakter.';
}
if (mb_strlen($data['fasilitas']) > 1000) {
    $errors['fasilitas'] = 'Fasilitas maksimal 1000 karakter.';
}
if (!preg_match('/^\d{2}:\d{2}$/', $data['jam_buka']) || !preg_match('/^\d{2}:\d{2}$/', $data['jam_tutup'])) {
    $errors['jam_buka'] = 'Format jam tidak valid.';
} elseif ($data['jam_tutup'] <= $data['jam_buka']) {
    $errors['jam_buka'] = 'Jam tutup harus setelah jam buka (hari yang sama).';
}

$slug = $id > 0 ? '' : buat_slug($data['nama']);
if ($id === 0 && $slug === '') {
    $errors['nama'] = 'Nama tidak bisa dijadikan URL, gunakan huruf dan angka.';
}

// foto (opsional)
$fotoPath = null;
if (($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $pesan = validasi_upload_gambar($_FILES['foto'], 3);
    if ($pesan) {
        $errors['foto'] = $pesan;
    }
}

// keunikan slug & cek lapangan lama
$lapanganLama = null;
if ($id > 0) {
    $st = db()->prepare('SELECT * FROM lapangans WHERE id = ? AND deleted_at IS NULL');
    $st->execute([$id]);
    $lapanganLama = $st->fetch();
    if (!$lapanganLama) {
        abort_page(404, 'Lapangan tidak ditemukan', 'Lapangan yang diubah tidak ada.');
    }
} else {
    $st = db()->prepare('SELECT id FROM lapangans WHERE slug = ?');
    $st->execute([$slug]);
    if ($st->fetch()) {
        $errors['nama'] = 'Nama ini menghasilkan URL yang sudah dipakai lapangan lain.';
    }
}

if ($errors) {
    flash('gagal', implode(' ', $errors));
    simpan_old($_POST);
    redirect($id > 0 ? 'admin/lapangan-form.php?id=' . $id : 'admin/lapangan-form.php');
}

// simpan foto bila diunggah
if (($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    try {
        $fotoPath = simpan_upload_gambar($_FILES['foto'], 'foto');
    } catch (RuntimeException $e) {
        flash('gagal', 'Gagal menyimpan foto. Coba lagi.');
        simpan_old($_POST);
        redirect($id > 0 ? 'admin/lapangan-form.php?id=' . $id : 'admin/lapangan-form.php');
    }
}

$adminId = (int) auth_user()['id'];

if ($id > 0) {
    $sql = 'UPDATE lapangans SET nama = ?, harga_sewa = ?, lokasi = ?, fasilitas = ?, jam_buka = ?, jam_tutup = ?';
    $par = [
        $data['nama'], (int) $data['harga_sewa'], $data['lokasi'],
        $data['fasilitas'] !== '' ? $data['fasilitas'] : null,
        $data['jam_buka'] . ':00', $data['jam_tutup'] . ':00',
    ];
    if ($fotoPath) {
        $sql .= ', foto = ?';
        $par[] = 'uploads/' . $fotoPath;
    }
    $sql .= ' WHERE id = ?';
    $par[] = $id;
    db()->prepare($sql)->execute($par);

    if ($lapanganLama['jam_buka'] !== $data['jam_buka'] . ':00' || $lapanganLama['jam_tutup'] !== $data['jam_tutup'] . ':00') {
        $baru = array_merge($lapanganLama, [
            'jam_buka'  => $data['jam_buka'] . ':00',
            'jam_tutup' => $data['jam_tutup'] . ':00',
        ]);
        regenerasi_jadwal_setelah_edit($baru);
        flash('berhasil', 'Lapangan diperbarui. Slot masa depan disesuaikan dengan jam operasional baru.');
    } else {
        flash('berhasil', 'Lapangan diperbarui.');
    }
} else {
    db()->prepare(
        'INSERT INTO lapangans (admin_id, nama, slug, harga_sewa, fasilitas, lokasi, foto, jam_buka, jam_tutup)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $adminId, $data['nama'], $slug, (int) $data['harga_sewa'],
        $data['fasilitas'] !== '' ? $data['fasilitas'] : null,
        $data['lokasi'], $fotoPath ? 'uploads/' . $fotoPath : null,
        $data['jam_buka'] . ':00', $data['jam_tutup'] . ':00',
    ]);
    $idBaru = (int) db()->lastInsertId();

    // B7 langkah 3: setelah lapangan tersimpan, slot langsung dibangkitkan
    $st = db()->prepare('SELECT * FROM lapangans WHERE id = ?');
    $st->execute([$idBaru]);
    $jumlah = buat_jadwal_lapangan($st->fetch());

    flash('berhasil', "Lapangan tersimpan. {$jumlah} slot dibangkitkan sampai H+" . (int) config('app.hari_ke_depan') . '.');
}

redirect('admin/lapangan.php');
