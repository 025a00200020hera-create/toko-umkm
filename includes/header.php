<?php
// includes/header.php

$akar = $akar ?? "";
$menuAktif = $menuAktif ?? "";

// Memeriksa status login admin.
$adminAktif = adminLogin();

// Menu utama.
$daftarMenu = [
    "katalog" => ["Katalog", "index.php"],
    "pesan" => ["Pesan", "pesan.php"],
];

// Menu admin mengikuti status login.
if ($adminAktif !== null) {
    $daftarMenu["produk"] = ["Admin: Produk", "admin/index.php"];
    $daftarMenu["pesanan"] = ["Admin: Pesanan", "admin/pesanan.php"];
    $daftarMenu["kategori"] = ["Admin: Kategori", "admin/kategori.php"];
    $daftarMenu["password"] = ["Ganti Password", "admin/ganti-password.php"];
} else {
    $daftarMenu["login"] = ["Login Admin", "admin/login.php"];
}

// Menu Tentang tetap dipertahankan.
$daftarMenu["tentang"] = ["Tentang", "tentang.php"];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= e($judulHalaman ?? "Halaman") ?>
        · <?= e($namaToko) ?>
    </title>

    <link rel="stylesheet" href="<?= e($akar) ?>style.css">
</head>

<body>

<header class="kepala">
    <h1>
        <a href="<?= e($akar) ?>index.php">
            <?= e($namaToko) ?>
        </a>
    </h1>

    <nav class="menu">
        <?php foreach ($daftarMenu as $kunci => [$label, $tautan]): ?>
            <a
                href="<?= e($akar . $tautan) ?>"
                class="<?= $kunci === $menuAktif ? "aktif" : "" ?>"
            >
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>

        <?php if ($adminAktif !== null): ?>
            <!-- Logout melalui POST -->
            <form
                action="<?= e($akar) ?>admin/logout.php"
                method="post"
                class="form-keluar"
            >
                <span class="pengguna">
                    <?= e($adminAktif["nama"]) ?>
                </span>

                <button type="submit" class="tombol--kecil tombol--sekunder">
                    Keluar
                </button>
            </form>
        <?php endif; ?>
    </nav>
</header>
</body>
</html>
