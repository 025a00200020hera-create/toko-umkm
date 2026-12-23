<?php
require_once "../includes/init.php";

// Memastikan admin sudah login
wajibLogin();

$judulHalaman = "Manajemen Kategori";
$menuAktif = "kategori";
$akar = "../";

$pesan = "";
$kesalahan = "";
$nama = "";

// Memproses form tambah kategori
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim((string) ($_POST["nama"] ?? ""));

    if ($nama === "") {
        $kesalahan = "Nama kategori wajib diisi.";
    } elseif (mb_strlen($nama) > 50) {
        $kesalahan = "Nama kategori maksimal 50 karakter.";
    } elseif (kategoriSudahAda($pdo, $nama)) {
        $kesalahan = "Nama kategori sudah tersedia.";
    } else {
        tambahKategori($pdo, $nama);

        header("Location: kategori.php?status=berhasil", true, 303);
        exit;
    }
}

// Pesan setelah berhasil menambahkan kategori
if (($_GET["status"] ?? "") === "berhasil") {
    $pesan = "Kategori berhasil ditambahkan.";
}

// Mengambil seluruh kategori
$daftarKategori = ambilSemuaKategori($pdo);

require_once "../includes/header.php";
?>

<main class="wadah">

    <h2>Manajemen Kategori</h2>

    <p class="info">
        Kelola daftar kategori produk UMKM Sekar Jagad Solo.
    </p>

    <?php
    // Menampilkan pesan flash setelah penghapusan kategori
    require_once "../includes/flash.php";
    ?>

    <?php if ($pesan !== ""): ?>
        <div class="alert alert--sukses">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($kesalahan !== ""): ?>
        <div class="alert alert--gagal">
            <?= e($kesalahan) ?>
        </div>
    <?php endif; ?>

    <section class="form">
        <h3>Tambah Kategori</h3>

        <form method="post">
            <div class="isian">
                <label for="nama">Nama Kategori</label>

                <input
                    type="text"
                    id="nama"
                    name="nama"
                    maxlength="50"
                    placeholder="Masukkan nama kategori"
                    value="<?= e($nama) ?>"
                    required
                >
            </div>

            <button type="submit" class="tombol">
                + Tambah Kategori
            </button>
        </form>
    </section>

    <section style="margin-top: 24px;">
        <h3 style="margin-bottom: 12px;">Daftar Kategori</h3>

        <?php if (count($daftarKategori) > 0): ?>

            <table class="tabel">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kategori</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($daftarKategori as $index => $kategori): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= e($kategori["nama"]) ?>
                            </td>

                            <td>
                                <a
                                    class="tombol tombol--kecil tombol--bahaya"
                                    href="kategori-hapus.php?id=<?= (int) $kategori["id"] ?>"
                                >
                                    Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>

            <p class="kosong">Belum ada kategori.</p>

        <?php endif; ?>
    </section>

</main>

<?php require_once "../includes/footer.php"; ?>
