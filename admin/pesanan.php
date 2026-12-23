<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";
wajibLogin();

// Memproses perubahan status pesanan
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idPesanan = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
    $statusBaru = (string) ($_POST["status"] ?? "");

    if (
        $idPesanan !== false &&
        $idPesanan !== null &&
        $idPesanan > 0 &&
        in_array($statusBaru, ["Diproses", "Selesai"], true)
    ) {
        ubahStatusPesanan($pdo, $idPesanan, $statusBaru);

        header("Location: pesanan.php?status=berhasil", true, 303);
        exit;
    }

    header("Location: pesanan.php?status=gagal", true, 303);
    exit;
}

// Mengambil seluruh data pesanan dari database
$daftarPesanan = ambilSemuaPesanan($pdo);

// Menghitung total omzet
$totalOmzet = array_sum(array_column($daftarPesanan, "total"));

// Pesan setelah redirect
$status = (string) ($_GET["status"] ?? "");

$judulHalaman = "Admin: Pesanan";
$menuAktif = "pesanan";
$akar = "../";

require __DIR__ . "/../includes/header.php";
?>

<main class="wadah">

    <h2>Daftar Pesanan</h2>

    <p class="info">
        <?= count($daftarPesanan) ?> pesanan ·
        Total <?= formatRupiah((int) $totalOmzet) ?>
    </p>

    <?php if ($status === "berhasil"): ?>
        <p class="alert alert--sukses">
            Status pesanan berhasil diperbarui.
        </p>
    <?php elseif ($status === "gagal"): ?>
        <p class="alert alert--gagal">
            Status pesanan gagal diperbarui.
        </p>
    <?php endif; ?>

    <?php if (count($daftarPesanan) === 0): ?>

        <p class="kosong">Belum ada pesanan.</p>

    <?php else: ?>

        <table class="tabel">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Waktu</th>
                    <th>Nama</th>
                    <th>Produk</th>
                    <th>Jumlah</th>
                    <th>Total</th>
                    <th>Catatan</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($daftarPesanan as $pesanan): ?>
                    <tr>
                        <td><?= e($pesanan["kode"]) ?></td>

                        <td><?= e(substr($pesanan["waktu"], 0, 16)) ?></td>

                        <td><?= e($pesanan["nama"]) ?></td>

                        <td><?= e($pesanan["produk"]) ?></td>

                        <td><?= (int) $pesanan["jumlah"] ?></td>

                        <td>
                            <?= formatRupiah((int) $pesanan["total"]) ?>
                        </td>

                        <td><?= e($pesanan["catatan"] ?? "") ?></td>

                        <td>
                            <form method="post">
                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $pesanan["id"] ?>"
                                >

                                <select name="status" required>
                                    <option
                                        value="Diproses"
                                        <?= $pesanan["status"] === "Diproses" ? "selected" : "" ?>
                                    >
                                        Diproses
                                    </option>

                                    <option
                                        value="Selesai"
                                        <?= $pesanan["status"] === "Selesai" ? "selected" : "" ?>
                                    >
                                        Selesai
                                    </option>
                                </select>

                                <button type="submit" class="tombol tombol--kecil">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
