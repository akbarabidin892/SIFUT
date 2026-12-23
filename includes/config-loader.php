<?php
/**
 * Memuat konfigurasi dan menimpanya dengan config.local.php bila ada.
 */

require_once dirname(__DIR__) . '/config/config.php';

function config(string $kunci, $bawaan = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require dirname(__DIR__) . '/config/config.php';
        $lokal = dirname(__DIR__) . '/config/config.local.php';
        if (is_file($lokal)) {
            $cfg = array_replace_recursive($cfg, require $lokal);
        }
    }

    $bagian = explode('.', $kunci);
    $nilai  = $cfg;
    foreach ($bagian as $b) {
        if (!is_array($nilai) || !array_key_exists($b, $nilai)) {
            return $bawaan;
        }
        $nilai = $nilai[$b];
    }
    return $nilai;
}
