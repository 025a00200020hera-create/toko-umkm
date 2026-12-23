<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

// Logout hanya dilakukan melalui metode POST.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php", true, 303);
    exit;
}

// Menghapus session login admin.
keluar();

// Mengarahkan pengguna kembali ke halaman login.
header("Location: login.php?keluar=1", true, 303);
exit;
