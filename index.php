<?php
declare(strict_types=1);

// Memanggil pengaturan, koneksi database, dan fungsi aplikasi
require __DIR__ . "/includes/init.php";
/** @var PDO $pdo */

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

// 4. Mengambil data produk berdasarkan pencarian dan filter
$produkTampil = ambilProduk(
    $pdo,
    $kataKunci,
    $kategoriDipilih,
    $urut
);

// 5. Menyiapkan informasi halaman
$judulHalaman = "Katalog";
$menuAktif = "katalog";

// Memanggil bagian header
require __DIR__ . "/includes/header.php";
?>

<main class="wadah">

    <!-- Form pencarian dan filter produk -->
    <form action="index.php" method="get" class="cari">

        <input
            type="search"
            name="q"
            placeholder="Cari produk..."
            value="<?= e($kataKunci) ?>"
        >

        <select name="kategori">
            <?php foreach ($daftarKategori as $kategori): ?>
                <option
                    value="<?= e($kategori) ?>"
                    <?= $kategori === $kategoriDipilih ? "selected" : "" ?>
                >
                    <?= e($kategori) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="urut">
            <option value="termurah" <?= $urut === "termurah" ? "selected" : "" ?>>
                Harga Termurah
            </option>

            <option value="termahal" <?= $urut === "termahal" ? "selected" : "" ?>>
                Harga Termahal
            </option>

            <option value="nama" <?= $urut === "nama" ? "selected" : "" ?>>
                Nama Produk
            </option>
        </select>

        <button type="submit">Terapkan</button>

    </form>

    <!-- Informasi jumlah produk -->
    <p class="info">
        <?= count($produkTampil) ?> produk ditemukan.
    </p>

    <!-- Daftar produk -->
    <section class="grid">

        <?php if (count($produkTampil) === 0): ?>
            <p class="kosong">Produk tidak ditemukan.</p>
        <?php endif; ?>

        <?php foreach ($produkTampil as $produk): ?>

            <?php $status = statusStok((int) $produk["stok"]); ?>

            <article class="kartu">

                <span class="<?= kelasBadge($status) ?>">
                    <?= e($status) ?>
                </span>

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
                    <?= formatRupiah((int) $produk["harga"]) ?>
                </p>

                <?php if ((int) $produk["stok"] > 0): ?>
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

<?php
// Memanggil bagian footer
require __DIR__ . "/includes/footer.php";
?>
