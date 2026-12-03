<?php
declare(strict_types=1);

require __DIR__ . "/data.php";
require __DIR__ . "/koneksi.php";
require __DIR__ . "/functions.php";

// 1. Mengambil kode dari URL
$kode = (string) filter_input(INPUT_GET, "kode");

// 2. Membaca satu produk dari database
$produk = ambilProdukByKode($pdo, $kode);

// 3. Jika produk tidak ditemukan, kirim status 404
if ($produk === null) {
    http_response_code(404);
}

// 4. Mengambil produk lain dalam kategori yang sama
$produkLain = [];

if ($produk !== null) {
    $produkLain = ambilProdukKategoriLain(
        $pdo,
        $produk["kategori"],
        $produk["kode"]
    );
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $produk ? e($produk["nama"]) : "Produk tidak ditemukan" ?> · <?= e($namaToko) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="kepala">
    <h1><?= e($namaToko) ?></h1>

    <nav class="menu">
        <a href="index.php">Katalog</a>
        <a href="pesan.php">Pesan</a>
        <a href="daftar-pesanan.php">Daftar Pesanan</a>
    </nav>
</header>

<main class="wadah sempit">

    <?php if ($produk === null): ?>

        <h2>Produk tidak ditemukan</h2>

        <p class="kosong">
            Kode produk "<?= e($kode) ?>" tidak ada di katalog.
        </p>

        <a class="tombol" href="index.php">Kembali ke katalog</a>

    <?php else: ?>

        <?php $status = statusStok((int) $produk["stok"]); ?>

        <article class="kartu detail">

            <span class="<?= kelasBadge($status) ?>">
                <?= e($status) ?>
            </span>

            <h2><?= e($produk["nama"]) ?></h2>

            <p class="kategori">
                <?= e($produk["kategori"]) ?> · <?= e($produk["kode"]) ?>
            </p>

            <p class="harga">
                <?= formatRupiah((int) $produk["harga"]) ?>
            </p>

            <p>
                <?= nl2br(e($produk["deskripsi"] ?? "")) ?>
            </p>

            <p class="info">
                Stok tersedia: <?= (int) $produk["stok"] ?>
            </p>

            <!-- Informasi berat produk -->
            <p class="info">
                Berat:
                <?= $produk["berat_gram"] !== null
                    ? e($produk["berat_gram"]) . " gram"
                    : "Belum diisi" ?>
            </p>

            <div style="display: flex; flex-direction: row; align-items: center; gap: 10px; margin-top: 15px; flex-wrap: wrap;">

                <?php if ((int) $produk["stok"] > 0): ?>
                    <a
                        class="tombol"
                        href="pesan.php?produk=<?= urlencode($produk["kode"]) ?>"
                        style="display: inline-block; width: auto;"
                    >
                        Pesan Sekarang
                    </a>
                <?php endif; ?>

                <a
                    class="tombol"
                    href="index.php"
                    style="display: inline-block; width: auto;"
                >
                    Kembali ke katalog
                </a>

            </div>

        </article>

        <!-- Produk lain dalam kategori yang sama -->
        <?php if (count($produkLain) > 0): ?>

            <section style="margin-top: 30px;">
                <h2>Produk lain di kategori ini</h2>

                <div class="grid-produk">

                    <?php foreach ($produkLain as $item): ?>

                        <article class="kartu">

                            <span class="<?= kelasBadge(statusStok((int) $item["stok"])) ?>">
                                <?= e(statusStok((int) $item["stok"])) ?>
                            </span>

                            <h3><?= e($item["nama"]) ?></h3>

                            <p class="harga">
                                <?= formatRupiah((int) $item["harga"]) ?>
                            </p>

                            <p class="info">
                                Stok: <?= (int) $item["stok"] ?>
                            </p>

                            <a
                                class="tombol"
                                href="produk.php?kode=<?= urlencode($item["kode"]) ?>"
                            >
                                Lihat Detail
                            </a>

                        </article>

                    <?php endforeach; ?>

                </div>
            </section>

        <?php endif; ?>

    <?php endif; ?>

</main>

<footer class="kaki">
    <p>
        &copy; <?= date("Y") ?> Pemrograman Web · Informatika TSU
    </p>
</footer>

</body>
</html>