<?php
declare(strict_types=1);

// Mengamankan output HTML
function e(mixed $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

// Mengubah angka menjadi format Rupiah
function formatRupiah(int $harga): string
{
    return 'Rp' . number_format($harga, 0, ',', '.');
}

// Menentukan status stok produk
function statusStok(int $stok): string
{
    if ($stok <= 0) {
        return 'Habis';
    } elseif ($stok <= 10) {
        return 'Menipis';
    } else {
        return 'Tersedia';
    }
}

// Menentukan warna badge berdasarkan status stok
function kelasBadge(string $status): string
{
    if ($status === "Habis") {
        return "badge habis";
    } elseif ($status === "Menipis") {
        return "badge menipis";
    } else {
        return "badge tersedia";
    }
}

// HO-5: Mengambil semua kategori dari database
function ambilSemuaKategori(PDO $pdo): array
{
    $sql = "SELECT id, nama FROM kategori ORDER BY nama";

    return $pdo->query($sql)->fetchAll();
}

// HO-5 dan Latihan Mandiri: Mengambil produk berdasarkan
// pencarian, kategori, dan pilihan pengurutan
function ambilProduk(
    PDO $pdo,
    string $kataKunci = "",
    string $kategori = "Semua",
    string $urut = "termurah"
): array {
    $sql = "SELECT p.kode, p.nama, p.deskripsi, p.harga, p.stok,
                   k.nama AS kategori
            FROM produk AS p
            JOIN kategori AS k ON k.id = p.id_kategori";

    $kondisi = [];
    $parameter = [];

    if ($kataKunci !== "") {
        $kondisi[] = "(p.nama LIKE :cari OR p.deskripsi LIKE :cari2)";
        $parameter["cari"] = "%" . $kataKunci . "%";
        $parameter["cari2"] = "%" . $kataKunci . "%";
    }

    if ($kategori !== "Semua") {
        $kondisi[] = "k.nama = :kategori";
        $parameter["kategori"] = $kategori;
    }

    if (count($kondisi) > 0) {
        $sql .= " WHERE " . implode(" AND ", $kondisi);
    }

    // Daftar putih pilihan pengurutan
    $daftarUrut = [
        "termurah" => "p.harga ASC",
        "termahal" => "p.harga DESC",
        "nama" => "p.nama ASC"
    ];

    // Pilihan tidak valid akan menggunakan termurah
    $orderBy = $daftarUrut[$urut] ?? $daftarUrut["termurah"];

    $sql .= " ORDER BY " . $orderBy;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parameter);

    return $stmt->fetchAll();
}

// HO-6: Validasi form pesanan berdasarkan produk dari database
function validasiPesanan(array $input, ?array $produk): array
{
    $kesalahan = [];

    // Nama: wajib, 3-50 karakter
    $panjangNama = mb_strlen($input["nama"]);

    if ($panjangNama === 0) {
        $kesalahan["nama"] = "Nama wajib diisi.";
    } elseif ($panjangNama < 3 || $panjangNama > 50) {
        $kesalahan["nama"] = "Nama harus 3-50 karakter.";
    }

    // WhatsApp: diawali 08 atau 628
    $waValid = filter_var($input["whatsapp"], FILTER_VALIDATE_REGEXP, [
        "options" => ["regexp" => "/^(08|628)[0-9]{8,12}$/"],
    ]);

    if ($input["whatsapp"] === "") {
        $kesalahan["whatsapp"] = "Nomor WhatsApp wajib diisi.";
    } elseif ($waValid === false) {
        $kesalahan["whatsapp"] = "Gunakan format 08xxxxxxxxxx (angka saja).";
    }

    // Produk: harus ditemukan di database dan stok tersedia
    if ($produk === null) {
        $kesalahan["kode_produk"] = "Pilih produk dari daftar.";
    } elseif ((int) $produk["stok"] === 0) {
        $kesalahan["kode_produk"] = "Maaf, stok produk ini habis.";
    }

    // Jumlah: bilangan bulat 1-20 dan tidak melebihi stok
    $jumlah = filter_var($input["jumlah"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1, "max_range" => 20],
    ]);

    if ($jumlah === false) {
        $kesalahan["jumlah"] = "Jumlah harus angka 1-20.";
    } elseif (
        $produk !== null &&
        (int) $produk["stok"] > 0 &&
        $jumlah > (int) $produk["stok"]
    ) {
        $kesalahan["jumlah"] = "Jumlah melebihi stok (tersisa {$produk['stok']}).";
    }

    // Catatan: opsional, maksimal 200 karakter
    if (mb_strlen($input["catatan"]) > 200) {
        $kesalahan["catatan"] = "Catatan maksimal 200 karakter.";
    }

    return $kesalahan;
}

// Penyimpanan sementara pesanan ke file JSON
function bacaPesanan(string $file): array
{
    if (!file_exists($file)) {
        return [];
    }

    $isi = json_decode((string) file_get_contents($file), true);

    return is_array($isi) ? $isi : [];
}

function simpanPesanan(string $file, array $pesananBaru): void
{
    $semua = bacaPesanan($file);
    $semua[] = $pesananBaru;

    $json = json_encode($semua, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    file_put_contents($file, $json, LOCK_EX);
}

// Membuat kode pesanan otomatis
function buatKodePesanan(int $nomorUrut): string
{
    return sprintf("PSN-%04d", $nomorUrut);
}

// HO-5: Menghitung jumlah produk pada setiap kategori
function ambilJumlahProdukKategori(PDO $pdo): array
{
    $sql = "SELECT k.nama, COUNT(p.id) AS jumlah
            FROM kategori AS k
            LEFT JOIN produk AS p ON k.id = p.id_kategori
            GROUP BY k.id, k.nama
            ORDER BY k.nama";

    return $pdo->query($sql)->fetchAll();
}

// HO-6: Mengambil satu produk berdasarkan kode
function ambilProdukByKode(PDO $pdo, string $kode): ?array
{
    $sql = "SELECT p.id, p.kode, p.nama, p.harga, p.stok,
                   p.deskripsi, p.berat_gram,
                   k.nama AS kategori
            FROM produk AS p
            JOIN kategori AS k ON k.id = p.id_kategori
            WHERE p.kode = :kode";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(["kode" => $kode]);

    $produk = $stmt->fetch();

    return $produk === false ? null : $produk;
}

// HO-6: Mengambil produk lain dalam kategori yang sama
function ambilProdukKategoriLain(
    PDO $pdo,
    string $kategori,
    string $kode
): array {
    $sql = "SELECT p.kode, p.nama, p.harga, p.stok
            FROM produk AS p
            JOIN kategori AS k ON k.id = p.id_kategori
            WHERE k.nama = :kategori
            AND p.kode <> :kode
            ORDER BY p.nama ASC
            LIMIT 3";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "kategori" => $kategori,
        "kode" => $kode
    ]);

    return $stmt->fetchAll();
}
