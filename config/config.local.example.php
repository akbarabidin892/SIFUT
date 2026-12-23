<?php
/**
 * Override konfigurasi lokal (opsional).
 * Salin file ini menjadi config/config.local.php lalu sesuaikan.
 * Nilai di sini menggantikan nilai di config/config.php.
 */
return [
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => '3306',
        'name'     => 'sifut_db',
        'user'     => 'root',
        'password' => '',
    ],
];
