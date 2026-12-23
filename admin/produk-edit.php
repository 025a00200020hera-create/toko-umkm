<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";
wajibLogin();

// 1. Tangkap ID dari URL
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1]
]);

$produk = is_int($id) ? ambilProdukById($pdo, $id) : null;

$judulHalaman = "Edit Produk";
$menuAktif = "produk";
$akar = "../";

// 2. Periksa apakah produk ditemukan
if ($produk === null) {
    http_response_code(404);

    require __DIR__ . "/../includes/header.php";

    echo '<main class="wadah sempit">
            <h2>Produk tidak ditemukan</h2>
            <a class="tombol" href="index.php">Kembali ke daftar produk</a>
          </main>';

    require __DIR__ . "/../includes/footer.php";
    exit;
}

// 3. Ambil daftar kategori
$daftarKategori = ambilSemuaKategori($pdo);
$idKategoriValid = array_map("intval", array_column($daftarKategori, "id"));

// 4. Isi awal form menggunakan data produk lama
$input = [
    "kode"        => $produk["kode"],
    "nama"        => $produk["nama"],
    "id_kategori" => (string) $produk["id_kategori"],
    "harga"       => (string) $produk["harga"],
    "stok"        => (string) $produk["stok"],
    "deskripsi"   => $produk["deskripsi"] ?? "",
];

$kesalahan = [];

// 5. Proses perubahan data produk
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = ambilInputProduk();
    $kesalahan = validasiProduk($input, $idKategoriValid);

    // Periksa apakah kode produk sudah digunakan produk lain
    if (
        !isset($kesalahan["kode"]) &&
        kodeProdukSudahDipakai($pdo, $input["kode"], $id)
    ) {
        $kesalahan["kode"] = "Kode {$input['kode']} sudah dipakai produk lain.";
    }

    
// Simpan perubahan jika tidak ada kesalahan
if (count($kesalahan) === 0) {
    ubahProduk($pdo, $id, $input);

    // P12: Simpan pesan flash sebelum redirect
    setFlash(
        "sukses",
        "Produk {$input['kode']} berhasil diperbarui."
    );

    header("Location: index.php", true, 303);
    exit;
}

}

// 6. Pengaturan form
$aksiForm = "produk-edit.php?id=" . $id;
$labelTombol = "Simpan Perubahan";

require __DIR__ . "/../includes/header.php";
?>

<main class="wadah sempit">
    <h2>Edit Produk <?= e($produk["kode"]) ?></h2>

    <p>
        <a
            class="tombol tombol--sekunder"
            href="../produk.php?kode=<?= urlencode($produk["kode"]) ?>"
        >
            Lihat di katalog
        </a>
    </p>

    <?php require __DIR__ . "/_form-produk.php"; ?>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
