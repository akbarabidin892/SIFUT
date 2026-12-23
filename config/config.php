<?php
/**
 * Konfigurasi SIFUT.
 * Nilai yang mungkin diubah pengelola (meniru config/sifut.php pada dokumen).
 * Kredensial database dapat dioverride lewat file config/config.local.php
 * tanpa menyentuh file ini — contoh ada di config/config.local.example.php.
 */

date_default_timezone_set('Asia/Jakarta'); // penting: slot jam & batas bayar dibanding waktu sekarang
mb_internal_encoding('UTF-8');

return [
    'app' => [
        'nama'             => 'SIFUT',
        'batas_bayar_jam'  => 24,   // SRS 5.5: batal otomatis jika bukti belum diunggah
        'hari_ke_depan'    => 14,   // jadwal dibangkitkan dan boleh dipesan sampai H+14
        'durasi_slot_jam'  => 1,    // slot per 1 jam (glosarium SRS)
        'rekening' => [             // REQ-4.1: ganti dengan rekening pengelola sebenarnya
            'bank'       => 'BCA',
            'nomor'      => '1234567890',
            'atas_nama'  => 'Pengelola Lapangan SIFUT',
        ],
    ],

    'db' => [
        'driver'   => 'mysql',          // 'mysql' (produksi) atau 'sqlite' (hanya untuk uji coba)
        'host'     => '127.0.0.1',
        'port'     => '3306',
        'name'     => 'sifut_db',
        'user'     => 'root',
        'password' => '',
        // jalur file SQLite bila driver = 'sqlite'
        'sqlite_path' => __DIR__ . '/sifut.sqlite',
    ],
];
