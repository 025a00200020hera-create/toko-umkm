<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";
wajibLogin();

// Mengambil ID produk dari URL.
$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

// Mencari data produk berdasarkan ID.
$produk = is_int($id) ? ambilProdukById($pdo, $id) : null;

$judulHalaman = "Hapus Produk";
$menuAktif = "produk";
$akar = "../";

// Jika produk tidak ditemukan.
if ($produk === null) {
    http_response_code(404);

    require __DIR__ . "/../includes/header.php";
    ?>
    <main class="wadah sempit">
        <h2>Produk tidak ditemukan</h2>
        <a class="tombol" href="index.php">Kembali ke daftar produk</a>
    </main>
    <?php
    require __DIR__ . "/../includes/footer.php";
    exit;
}

// Memeriksa jumlah pesanan yang menggunakan produk.
$jumlahPesanan = hitungPesananProduk($pdo, $id);
$kode = $produk["kode"];

// Proses penghapusan hanya dilakukan melalui POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($jumlahPesanan > 0) {
        setFlash(
            "gagal",
            "Produk $kode tidak dapat dihapus karena sudah memiliki pesanan."
        );
    } else {
        try {
            if (hapusProduk($pdo, $id)) {
                setFlash("sukses", "Produk $kode berhasil dihapus.");
            } else {
                setFlash("gagal", "Produk sudah tidak ada.");
            }
        } catch (PDOException $e) {
            error_log("Hapus produk gagal: " . $e->getMessage());

            setFlash(
                "gagal",
                "Produk $kode tidak dapat dihapus karena masih dipakai data lain."
            );
        }
    }

    header("Location: index.php", true, 303);
    exit;
}

// Menampilkan halaman konfirmasi.
require __DIR__ . "/../includes/header.php";
?>

<main class="wadah sempit">
    <h2>Hapus Produk?</h2>

    <div class="kartu konfirmasi">
        <p>
            <strong>
                <?= e($produk["kode"]) ?> · <?= e($produk["nama"]) ?>
            </strong>
        </p>

        <p>
            Harga <?= formatRupiah($produk["harga"]) ?>
            · Stok <?= $produk["stok"] ?>
        </p>
    </div>

    <?php if ($jumlahPesanan > 0): ?>

        <p class="alert alert--gagal">
            Produk ini sudah dipesan <?= $jumlahPesanan ?> kali,
            sehingga tidak dapat dihapus.
            Riwayat pesanan harus tetap utuh.
        </p>

        <a class="tombol tombol--sekunder" href="index.php">
            Kembali
        </a>

    <?php else: ?>

        <p class="alert alert--peringatan">
            Data yang dihapus tidak dapat dikembalikan.
            Apakah Anda yakin ingin menghapus produk ini?
        </p>

        <form
            action="produk-hapus.php?id=<?= $id ?>"
            method="post"
            class="aksi-hapus"
        >
            <button type="submit" class="tombol tombol--bahaya">
                Ya, hapus
            </button>

            <a class="tombol tombol--sekunder" href="index.php">
                Batal
            </a>
        </form>

    <?php endif; ?>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
