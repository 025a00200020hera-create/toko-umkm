<?php
declare(strict_types=1);

require __DIR__ . "/includes/init.php";

// Mengambil daftar produk dari database
$daftarProduk = ambilProduk($pdo);

// 1. Nilai awal form
$input = [
    "nama"        => "",
    "whatsapp"    => "",
    "kode_produk" => (string) filter_input(INPUT_GET, "produk"),
    "jumlah"      => "1",
    "catatan"     => "",
];

$kesalahan = [];

// 2. Proses jika form dikirim menggunakan POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 2a. Mengambil dan merapikan isian
    $input = [
        "nama"        => trim((string) filter_input(INPUT_POST, "nama")),
        "whatsapp"    => trim((string) filter_input(INPUT_POST, "whatsapp")),
        "kode_produk" => (string) filter_input(INPUT_POST, "kode_produk"),
        "jumlah"      => trim((string) filter_input(INPUT_POST, "jumlah")),
        "catatan"     => trim((string) filter_input(INPUT_POST, "catatan")),
    ];

    // 2b. Mencari produk berdasarkan kode
    $produk = ambilProdukByKode($pdo, $input["kode_produk"]);

    // Validasi data pesanan
    $kesalahan = validasiPesanan($input, $produk);

    // 2c. Jika tidak ada kesalahan, simpan pesanan dan kurangi stok
    if (count($kesalahan) === 0) {
        try {
            $kode = simpanPesanan($pdo, $produk, $input);

            // Redirect POST ke GET (PRG)
            header(
                "Location: pesan.php?status=berhasil&kode=" . urlencode($kode),
                true,
                303
            );
            exit;

        } catch (RuntimeException $e) {
            // Stok mungkin berubah karena pesanan pembeli lain
            $kesalahan["jumlah"] = "Maaf, stok baru saja berubah. Silakan periksa lagi.";
        }
    }
}

// 3. Membaca status setelah redirect melalui GET
$status = filter_input(INPUT_GET, "status");

$kodeBaru = filter_input(
    INPUT_GET,
    "kode",
    FILTER_VALIDATE_REGEXP,
    [
        "options" => [
            "regexp" => "/^PSN-[0-9A-F]{4,6}$/"
        ]
    ]
);

$berhasil = ($status === "berhasil" && is_string($kodeBaru));

// 4. Pengaturan tampilan halaman
$judulHalaman = "Pesan";
$menuAktif = "pesan";

require __DIR__ . "/includes/header.php";
?>

<main class="wadah sempit">
    <h2>Form Pemesanan</h2>

    <?php if ($berhasil): ?>
        <p class="alert alert--sukses">
            Terima kasih! Pesanan
            <strong><?= e($kodeBaru) ?></strong>
            sudah kami terima.
            Admin akan menghubungi Anda lewat WhatsApp.
        </p>
    <?php endif; ?>

    <?php if (count($kesalahan) > 0): ?>
        <p class="alert alert--gagal">
            Periksa kembali isian yang ditandai merah.
        </p>
    <?php endif; ?>

    <form action="pesan.php" method="post" class="form" novalidate>

        <div class="isian">
            <label for="nama">Nama lengkap</label>
            <input type="text" id="nama" name="nama"
                   value="<?= e($input["nama"]) ?>">
            <?php if (isset($kesalahan["nama"])): ?>
                <small class="galat"><?= e($kesalahan["nama"]) ?></small>
            <?php endif; ?>
        </div>

        <div class="isian">
            <label for="whatsapp">Nomor WhatsApp</label>
            <input type="tel" id="whatsapp" name="whatsapp"
                   placeholder="08xxxxxxxxxx"
                   value="<?= e($input["whatsapp"]) ?>">
            <?php if (isset($kesalahan["whatsapp"])): ?>
                <small class="galat"><?= e($kesalahan["whatsapp"]) ?></small>
            <?php endif; ?>
        </div>

        <div class="isian">
            <label for="kode_produk">Produk</label>
            <select id="kode_produk" name="kode_produk">
                <option value="">-- pilih produk --</option>

                <?php foreach ($daftarProduk as $item): ?>
                    <option value="<?= e($item["kode"]) ?>"
                        <?= $item["kode"] === $input["kode_produk"] ? "selected" : "" ?>
                        <?= (int) $item["stok"] === 0 ? "disabled" : "" ?>>
                        <?= e($item["nama"]) ?> ·
                        <?= formatRupiah((int) $item["harga"]) ?>
                        <?= (int) $item["stok"] === 0 ? "(habis)" : "" ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if (isset($kesalahan["kode_produk"])): ?>
                <small class="galat"><?= e($kesalahan["kode_produk"]) ?></small>
            <?php endif; ?>
        </div>

        <div class="isian">
            <label for="jumlah">Jumlah</label>
            <input type="number" id="jumlah" name="jumlah"
                   min="1" max="20"
                   value="<?= e($input["jumlah"]) ?>">
            <?php if (isset($kesalahan["jumlah"])): ?>
                <small class="galat"><?= e($kesalahan["jumlah"]) ?></small>
            <?php endif; ?>
        </div>

        <div class="isian">
            <label for="catatan">Catatan (opsional)</label>
            <textarea id="catatan" name="catatan" rows="3"><?= e($input["catatan"]) ?></textarea>
            <?php if (isset($kesalahan["catatan"])): ?>
                <small class="galat"><?= e($kesalahan["catatan"]) ?></small>
            <?php endif; ?>
        </div>

        <button type="submit" class="tombol">Kirim Pesanan</button>
    </form>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>
