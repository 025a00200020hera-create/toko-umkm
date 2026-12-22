<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

// Proses tambah stok
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idProduk = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

    if ($idProduk !== false && $idProduk !== null && $idProduk > 0) {
        $stmt = $pdo->prepare(
            "UPDATE produk SET stok = stok + 10 WHERE id = :id"
        );

        $stmt->execute(["id" => $idProduk]);
    }

    // Redirect setelah proses POST (PRG)
    header("Location: index.php?status=stok_ditambah", true, 303);
    exit;
}

// Mengambil daftar produk
$daftarProduk = ambilProduk($pdo);

// Mengambil status dari URL
$status = (string) filter_input(INPUT_GET, "status");

$kodeProduk = filter_input(INPUT_GET, "kode", FILTER_VALIDATE_REGEXP, [
    "options" => ["regexp" => "/^[A-Z][A-Z0-9]{1,9}$/"],
]);

// Menggunakan fungsi pesanStatusProduk()
$pesanSukses = is_string($kodeProduk)
    ? pesanStatusProduk($status, $kodeProduk)
    : "";

$judulHalaman = "Admin: Produk";
$menuAktif = "produk";
$akar = "../";

require __DIR__ . "/../includes/header.php";
?>

<main class="wadah">

    <div class="baris-judul">
        <h2>Kelola Produk</h2>
        <a class="tombol" href="produk-tambah.php">+ Tambah Produk</a>
    </div>

    <?php if ($pesanSukses !== ""): ?>
        <p class="alert alert--sukses">
            <?= e($pesanSukses) ?>
        </p>
    <?php endif; ?>

    <?php if ($status === "stok_ditambah"): ?>
        <p class="alert alert--sukses">
            Stok produk berhasil ditambahkan 10.
        </p>
    <?php endif; ?>

    <p class="alert alert--peringatan">
        Halaman admin belum dilindungi login. Login ditambahkan di Pertemuan 12.
    </p>

    <table class="tabel">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($daftarProduk as $produk): ?>
                <tr>
                    <td><?= e($produk["kode"]) ?></td>
                    <td><?= e($produk["nama"]) ?></td>
                    <td><?= e($produk["kategori"]) ?></td>
                    <td><?= formatRupiah((int) $produk["harga"]) ?></td>
                    <td><?= (int) $produk["stok"] ?></td>
                    <td>
                        <a
                            class="tombol tombol--kecil"
                            href="produk-edit.php?id=<?= (int) $produk["id"] ?>"
                        >Edit</a>

                        <form method="post" style="display: inline;">
                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $produk["id"] ?>"
                            >

                            <button
                                type="submit"
                                class="tombol tombol--kecil"
                            >+10 Stok</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
