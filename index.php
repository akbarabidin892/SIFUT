<?php
/** Beranda: pengunjung login diarahkan sesuai peran, tamu ke halaman masuk. */
require_once __DIR__ . '/includes/auth.php';

redirect(auth_check() ? halaman_awal(auth_user()) : 'masuk.php');
