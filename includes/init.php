<?php
declare(strict_types=1);

// Memanggil file konfigurasi dan fungsi
require __DIR__ . "/config.php";
require __DIR__ . "/koneksi.php";
require __DIR__ . "/functions.php";
require __DIR__ . "/auth.php";

// Memulai session pada semua halaman
session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);
