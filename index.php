<?php
declare(strict_types=1);

// ---------- 1. LOGIKA (di atas, sebelum HTML) ----------

// Memanggil file data dan fungsi
require __DIR__ . "/data.php";
require __DIR__ . "/functions.php";

// Daftar kategori yang tersedia
$daftarKategori = ["Semua", "Makanan", "Minuman", "Fashion", "Kerajinan"];

// Mengambil kategori dari URL
$kategoriDipilih = $_GET["kategori"] ?? "Semua";

// Memeriksa apakah kategori termasuk daftar yang diizinkan
if (!in_array($kategoriDipilih, $daftarKategori, true)) {
    $kategoriDipilih = "Semua";
}

// Memfilter produk berdasarkan kategori
$produkTampil = filterKategori($daftarProduk, $kategoriDipilih);

// Menghitung jumlah produk yang stoknya habis
$jumlahHabis = count(
    array_filter(
        $daftarProduk,
        fn(array $p): bool => $p["stok"] === 0
    )
);

// Menghitung nilai seluruh stok produk
$nilaiStok = hitungNilaiStok($daftarProduk);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Katalog <?= e($namaToko) ?></title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- Bagian kepala website -->
    <header class="kepala">

        <h1><?= e($namaToko) ?></h1>

        <p>
            <?= count($daftarProduk) ?> produk ·
            <?= $jumlahHabis ?> habis ·
            Nilai stok <?= formatRupiah($nilaiStok) ?>
        </p>

        <!-- Tombol filter kategori -->
        <nav class="filter">

            <?php foreach ($daftarKategori as $kategori): ?>

                <a
                    href="?kategori=<?= urlencode($kategori) ?>"
                    class="<?= $kategori === $kategoriDipilih ? 'aktif' : '' ?>"
                >
                    <?= e($kategori) ?>
                </a>

            <?php endforeach; ?>

        </nav>

    </header>

    <!-- Bagian utama katalog -->
    <main class="grid">

        <?php if (count($produkTampil) === 0): ?>

            <p class="kosong">
                Belum ada produk di kategori ini.
            </p>

        <?php endif; ?>

        <!-- Menampilkan kartu produk secara berulang -->
        <?php foreach ($produkTampil as $produk): ?>

            <?php $status = statusStok($produk["stok"]); ?>

            <article class="kartu">

                <span class="<?= kelasBadge($status) ?>">
                    <?= $status ?>
                </span>

                <h2><?= $produk["nama"] ?></h2>

                <p class="kategori">
                    <?= e($produk["kategori"]) ?> ·
                    <?= e($produk["kode"]) ?>
                </p>

                <p class="harga">
                    <?= formatRupiah($produk["harga"]) ?>
                </p>

                <?php $promo = labelPromo($produk["harga"]); ?>

                <?php if ($promo !== ""): ?>
                    <p class="promo"><?= e($promo) ?></p>
                <?php endif; ?>
                
                <p class="stok">
                    Jumlah stok <?= e($produk["nama"]) ?>
                </p>

            </article>

        <?php endforeach; ?>

    </main>

    <!-- Bagian bawah website -->
    <footer class="kaki">

        <p>
            &copy; <?= date("Y") ?> Pemrograman Web · Informatika TSU
        </p>

    </footer>

</body>
</html>