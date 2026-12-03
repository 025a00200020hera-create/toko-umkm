<?php
declare(strict_types=1);

require __DIR__ . "/data.php";
require __DIR__ . "/koneksi.php";
require __DIR__ . "/functions.php";

// 1. Menangkap parameter dari URL
$kataKunci = trim((string) filter_input(INPUT_GET, "q"));
$kategoriDipilih = (string) filter_input(INPUT_GET, "kategori");
$urut = (string) filter_input(INPUT_GET, "urut");

// 2. Mengambil daftar kategori beserta jumlah produknya
$dataJumlahKategori = ambilJumlahProdukKategori($pdo);

$daftarKategori = ["Semua"];

foreach ($dataJumlahKategori as $item) {
    $daftarKategori[] = $item["nama"];
}

// Memeriksa kategori yang dipilih
if (!in_array($kategoriDipilih, $daftarKategori, true)) {
    $kategoriDipilih = "Semua";
}

// 3. Memeriksa pilihan pengurutan
$daftarPilihanUrut = ["termurah", "termahal", "nama"];

if (!in_array($urut, $daftarPilihanUrut, true)) {
    $urut = "termurah";
}

// 4. Mengambil produk berdasarkan pencarian, kategori, dan urutan
$produkTampil = ambilProduk(
    $pdo,
    $kataKunci,
    $kategoriDipilih,
    $urut
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog · <?= e($namaToko) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="kepala">
    <h1><?= e($namaToko) ?></h1>

    <nav class="menu">
        <a href="index.php" class="aktif">Katalog</a>
        <a href="pesan.php">Pesan</a>
        <a href="daftar-pesanan.php">Daftar Pesanan</a>
        <a href="ringkasan.php">Ringkasan</a>
    </nav>
</header>

<main class="wadah">

    <!-- Form pencarian, filter kategori, dan pengurutan -->
    <form action="index.php" method="get" class="cari">

        <input
            type="search"
            name="q"
            placeholder="Cari produk..."
            value="<?= e($kataKunci) ?>"
        >

        <select name="kategori">
            <option value="Semua"
                <?= $kategoriDipilih === "Semua" ? "selected" : "" ?>>
                Semua
            </option>

            <?php foreach ($dataJumlahKategori as $item): ?>
                <option
                    value="<?= e($item["nama"]) ?>"
                    <?= $kategoriDipilih === $item["nama"] ? "selected" : "" ?>
                >
                    <?= e($item["nama"]) ?> (<?= $item["jumlah"] ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <select name="urut">
            <option value="termurah"
                <?= $urut === "termurah" ? "selected" : "" ?>>
                Harga Termurah
            </option>

            <option value="termahal"
                <?= $urut === "termahal" ? "selected" : "" ?>>
                Harga Termahal
            </option>

            <option value="nama"
                <?= $urut === "nama" ? "selected" : "" ?>>
                Nama Produk
            </option>
        </select>

        <button type="submit">Terapkan</button>

    </form>

    <!-- Jumlah produk ditemukan -->
    <p class="info">
        <?= count($produkTampil) ?> produk ditemukan.
    </p>

    <!-- Daftar produk -->
    <section class="grid">

        <?php if (count($produkTampil) === 0): ?>
            <p class="kosong">Produk tidak ditemukan.</p>
        <?php endif; ?>

        <?php foreach ($produkTampil as $produk): ?>

            <?php
            // Menentukan status berdasarkan jumlah stok
            $stok = (int) $produk["stok"];

            if ($stok <= 0) {
                $status = "Habis";
                $kelasStatus = "habis";
            } elseif ($stok <= 10) {
                $status = "Menipis";
                $kelasStatus = "menipis";
            } else {
                $status = "Tersedia";
                $kelasStatus = "tersedia";
            }
            ?>

            <article class="kartu">

                <div class="badge <?= $kelasStatus ?>">
                    <?= e($status) ?>
                </div>

                <h2>
                    <a href="produk.php?kode=<?= urlencode($produk["kode"]) ?>">
                        <?= e($produk["nama"]) ?>
                    </a>
                </h2>

                <p class="kategori">
                    <?= e($produk["kategori"]) ?> ·
                    <?= e($produk["kode"]) ?>
                </p>

                <p class="harga">
                    <?= formatRupiah($produk["harga"]) ?>
                </p>

                <?php if ($stok > 0): ?>
                    <a
                        class="tombol"
                        href="pesan.php?produk=<?= urlencode($produk["kode"]) ?>"
                    >
                        Pesan
                    </a>
                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    </section>

</main>

<footer class="kaki">
    <p>
        &copy; <?= date("Y") ?> Pemrograman Web · Informatika TSU
    </p>
</footer>

</body>
</html>
