<?php
// includes/header.php

$akar = $akar ?? "";
$menuAktif = $menuAktif ?? "";

$daftarMenu = [
    "katalog" => ["Katalog", "index.php"],
    "pesan" => ["Pesan", "pesan.php"],
    "produk" => ["Admin: Produk", "admin/index.php"],
    "pesanan" => ["Admin: Pesanan", "admin/pesanan.php"],
    "kategori" => ["Admin: Kategori", "admin/kategori.php"],
    "tentang" => ["Tentang", "tentang.php"],
];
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
    </nav>
</header>
