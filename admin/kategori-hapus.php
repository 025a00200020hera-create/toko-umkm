<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";
wajibLogin();

// Mengambil ID kategori dari URL.
$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

// Mencari kategori berdasarkan ID.
$kategori = is_int($id) ? ambilKategoriById($pdo, $id) : null;

$judulHalaman = "Hapus Kategori";
$menuAktif = "kategori";
$akar = "../";

// Jika kategori tidak ditemukan.
if ($kategori === null) {
    http_response_code(404);

    require __DIR__ . "/../includes/header.php";
    ?>
    <main class="wadah sempit">
        <h2>Kategori tidak ditemukan</h2>
        <a class="tombol" href="kategori.php">Kembali</a>
    </main>
    <?php
    require __DIR__ . "/../includes/footer.php";
    exit;
}

// Menghitung produk yang menggunakan kategori.
$jumlahProduk = hitungProdukKategori($pdo, $id);

// Proses hapus hanya melalui POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if ($jumlahProduk > 0) {
        setFlash(
            "gagal",
            "Kategori {$kategori['nama']} tidak dapat dihapus karena masih digunakan oleh {$jumlahProduk} produk."
        );
    } else {
        try {
            if (hapusKategori($pdo, $id)) {
                setFlash(
                    "sukses",
                    "Kategori {$kategori['nama']} berhasil dihapus."
                );
            } else {
                setFlash("gagal", "Kategori gagal dihapus.");
            }
        } catch (PDOException $e) {
            error_log("Hapus kategori gagal: " . $e->getMessage());

            setFlash(
                "gagal",
                "Kategori tidak dapat dihapus karena masih digunakan oleh data lain."
            );
        }
    }

    header("Location: kategori.php", true, 303);
    exit;
}

require __DIR__ . "/../includes/header.php";
?>

<main class="wadah sempit">

    <h2>Hapus Kategori?</h2>

    <div class="kartu konfirmasi">
        <p>
            Nama kategori:
            <strong><?= e($kategori["nama"]) ?></strong>
        </p>
    </div>

    <?php if ($jumlahProduk > 0): ?>

        <p class="alert alert--gagal">
            Kategori ini masih digunakan oleh
            <?= $jumlahProduk ?> produk sehingga tidak dapat dihapus.
            Pindahkan produk ke kategori lain terlebih dahulu.
        </p>

        <a class="tombol tombol--sekunder" href="kategori.php">
            Kembali
        </a>

    <?php else: ?>

        <p class="alert alert--peringatan">
            Apakah kamu yakin ingin menghapus kategori ini?
            Data yang dihapus tidak dapat dikembalikan.
        </p>

        <form
            action="kategori-hapus.php?id=<?= $id ?>"
            method="post"
            class="aksi-hapus"
        >
            <button type="submit" class="tombol tombol--bahaya">
                Ya, hapus kategori
            </button>

            <a class="tombol tombol--sekunder" href="kategori.php">
                Batal
            </a>
        </form>

    <?php endif; ?>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
