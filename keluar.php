<?php
/** Keluar: hanya POST dengan CSRF (meniru POST /keluar). */
require_once __DIR__ . '/includes/auth.php';

if (is_post()) {
    csrf_verify();
    keluar_session();
    redirect('masuk.php');
}
redirect('index.php');
