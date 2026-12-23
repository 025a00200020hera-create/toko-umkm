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

// HO-5: Mengambil produk berdasarkan pencarian,
// kategori, dan pilihan pengurutan
function ambilProduk(
    PDO $pdo,
    string $kataKunci = "",
    string $kategori = "Semua",
    string $urut = "termurah"
): array {
    $sql = "SELECT p.id, p.kode, p.nama, p.deskripsi, p.harga, p.stok,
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

    $daftarUrut = [
        "termurah" => "p.harga ASC",
        "termahal" => "p.harga DESC",
        "nama" => "p.nama ASC"
    ];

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

    // Nama wajib diisi, 3-50 karakter
    $panjangNama = mb_strlen($input["nama"]);

    if ($panjangNama === 0) {
        $kesalahan["nama"] = "Nama wajib diisi.";
    } elseif ($panjangNama < 3 || $panjangNama > 50) {
        $kesalahan["nama"] = "Nama harus 3-50 karakter.";
    }

    // WhatsApp diawali 08 atau 628
    $waValid = filter_var($input["whatsapp"], FILTER_VALIDATE_REGEXP, [
        "options" => ["regexp" => "/^(08|628)[0-9]{8,12}$/"],
    ]);

    if ($input["whatsapp"] === "") {
        $kesalahan["whatsapp"] = "Nomor WhatsApp wajib diisi.";
    } elseif ($waValid === false) {
        $kesalahan["whatsapp"] = "Gunakan format 08xxxxxxxxxx (angka saja).";
    }

    // Produk harus ditemukan dan stok tersedia
    if ($produk === null) {
        $kesalahan["kode_produk"] = "Pilih produk dari daftar.";
    } elseif ((int) $produk["stok"] === 0) {
        $kesalahan["kode_produk"] = "Maaf, stok produk ini habis.";
    }

    // Jumlah pesanan 1-20 dan tidak melebihi stok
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

    // Catatan opsional, maksimal 200 karakter
    if (mb_strlen($input["catatan"]) > 200) {
        $kesalahan["catatan"] = "Catatan maksimal 200 karakter.";
    }

    return $kesalahan;
}

// HO-5: Menghitung jumlah produk setiap kategori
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

// HO-2: Membuat kode pesanan secara acak
function buatKodePesanan(): string
{
    return "PSN-" . strtoupper(bin2hex(random_bytes(3)));
}

// HO-2: Menyimpan pesanan dan mengurangi stok dalam satu transaksi
function simpanPesanan(PDO $pdo, array $produk, array $input): string
{
    $kode = buatKodePesanan();
    $jumlah = (int) $input["jumlah"];

    $pdo->beginTransaction();

    try {
        // 1. CREATE: Menyimpan data pesanan
        $stmt = $pdo->prepare(
            "INSERT INTO pesanan
            (kode, waktu, nama, whatsapp, id_produk, jumlah, harga_satuan, catatan)
            VALUES
            (:kode, :waktu, :nama, :whatsapp, :id_produk, :jumlah, :harga_satuan, :catatan)"
        );

        $stmt->execute([
            "kode" => $kode,
            "waktu" => date("Y-m-d H:i:s"),
            "nama" => $input["nama"],
            "whatsapp" => $input["whatsapp"],
            "id_produk" => $produk["id"],
            "jumlah" => $jumlah,
            "harga_satuan" => $produk["harga"],
            "catatan" => $input["catatan"] === "" ? null : $input["catatan"],
        ]);

        // 2. UPDATE: Mengurangi stok produk
        $stmt = $pdo->prepare(
            "UPDATE produk
            SET stok = stok - :jumlah
            WHERE id = :id AND stok >= :jumlah_cek"
        );

        $stmt->execute([
            "jumlah" => $jumlah,
            "id" => $produk["id"],
            "jumlah_cek" => $jumlah,
        ]);

        // Memeriksa apakah stok berhasil dikurangi
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException("Stok tidak mencukupi.");
        }

        // Jika berhasil, simpan transaksi
        $pdo->commit();

        return $kode;

    } catch (Throwable $e) {
        // Jika gagal, batalkan seluruh transaksi
        $pdo->rollBack();

        throw $e;
    }
}

// HO-3: Mengambil satu produk berdasarkan ID
function ambilProdukById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, kode, nama, id_kategori, harga, stok, deskripsi
         FROM produk
         WHERE id = :id"
    );

    $stmt->execute(["id" => $id]);

    $produk = $stmt->fetch();

    return $produk === false ? null : $produk;
}

// HO-3: Mengambil semua data pesanan dari database
function ambilSemuaPesanan(PDO $pdo): array
{
    $sql = "SELECT ps.id, ps.kode, ps.waktu, ps.nama, ps.whatsapp,
                   ps.jumlah, ps.harga_satuan,
                   ps.jumlah * ps.harga_satuan AS total,
                   ps.catatan, ps.status,
                   pr.nama AS produk
            FROM pesanan AS ps
            JOIN produk AS pr ON pr.id = ps.id_produk
            ORDER BY ps.waktu DESC, ps.id DESC";

    return $pdo->query($sql)->fetchAll();
}

// HO-4: Mengambil isian dari form produk
function ambilInputProduk(): array
{
    return [
        "kode"        => strtoupper(trim((string) filter_input(INPUT_POST, "kode"))),
        "nama"        => trim((string) filter_input(INPUT_POST, "nama")),
        "id_kategori" => (string) filter_input(INPUT_POST, "id_kategori"),
        "harga"       => trim((string) filter_input(INPUT_POST, "harga")),
        "stok"        => trim((string) filter_input(INPUT_POST, "stok")),
        "deskripsi"   => trim((string) filter_input(INPUT_POST, "deskripsi")),
    ];
}

// HO-4: Validasi form tambah dan edit produk
function validasiProduk(array $input, array $idKategoriValid): array
{
    $kesalahan = [];

    // Validasi kode produk
    if (!preg_match("/^[A-Z][A-Z0-9]{1,9}$/", $input["kode"])) {
        $kesalahan["kode"] = "Kode 2-10 karakter, huruf besar di depan, lalu huruf besar atau angka (contoh P07).";
    }

    // Validasi nama produk
    $panjangNama = mb_strlen($input["nama"]);

    if ($panjangNama < 3 || $panjangNama > 100) {
        $kesalahan["nama"] = "Nama produk harus 3-100 karakter.";
    }

    // Validasi kategori
    $idKategori = filter_var($input["id_kategori"], FILTER_VALIDATE_INT);

    if ($idKategori === false || !in_array($idKategori, $idKategoriValid, true)) {
        $kesalahan["id_kategori"] = "Pilih kategori dari daftar.";
    }

    // Validasi harga
    $harga = filter_var($input["harga"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 500, "max_range" => 100000000],
    ]);

    if ($harga === false) {
        $kesalahan["harga"] = "Harga harus angka bulat, minimal 500.";
    }

    // Validasi stok
    $stok = filter_var($input["stok"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 0, "max_range" => 10000],
    ]);

    if ($stok === false) {
        $kesalahan["stok"] = "Stok harus angka bulat 0-10000.";
    }

    // Validasi deskripsi
    if (mb_strlen($input["deskripsi"]) > 1000) {
        $kesalahan["deskripsi"] = "Deskripsi maksimal 1000 karakter.";
    }

    return $kesalahan;
}

// HO-4: Memeriksa apakah kode produk sudah digunakan
function kodeProdukSudahDipakai(
    PDO $pdo,
    string $kode,
    int $kecualiId = 0
): bool {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM produk
         WHERE kode = :kode AND id <> :id"
    );

    $stmt->execute([
        "kode" => $kode,
        "id" => $kecualiId
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

// HO-4: Menambahkan produk baru ke database
function tambahProduk(PDO $pdo, array $data): int
{
    $sql = "INSERT INTO produk
            (kode, nama, id_kategori, harga, stok, deskripsi)
            VALUES
            (:kode, :nama, :id_kategori, :harga, :stok, :deskripsi)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        "kode" => $data["kode"],
        "nama" => $data["nama"],
        "id_kategori" => (int) $data["id_kategori"],
        "harga" => (int) $data["harga"],
        "stok" => (int) $data["stok"],
        "deskripsi" => $data["deskripsi"] === "" ? null : $data["deskripsi"],
    ]);

    return (int) $pdo->lastInsertId();
}

// HO-5: Mengubah data produk
function ubahProduk(PDO $pdo, int $id, array $data): void
{
    $sql = "UPDATE produk
            SET kode = :kode,
                nama = :nama,
                id_kategori = :id_kategori,
                harga = :harga,
                stok = :stok,
                deskripsi = :deskripsi
            WHERE id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "kode"        => $data["kode"],
        "nama"        => $data["nama"],
        "id_kategori" => (int) $data["id_kategori"],
        "harga"       => (int) $data["harga"],
        "stok"        => (int) $data["stok"],
        "deskripsi"   => $data["deskripsi"] === "" ? null : $data["deskripsi"],
        "id"          => $id,
    ]);
}

// P11: Memeriksa apakah nama kategori sudah digunakan
function kategoriSudahAda(PDO $pdo, string $nama): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM kategori WHERE nama = :nama"
    );

    $stmt->execute(["nama" => $nama]);

    return (int) $stmt->fetchColumn() > 0;
}

// P11: Menambahkan kategori baru ke database
function tambahKategori(PDO $pdo, string $nama): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO kategori (nama) VALUES (:nama)"
    );

    $stmt->execute(["nama" => $nama]);
}

// P11: Mengubah status pesanan
function ubahStatusPesanan(PDO $pdo, int $id, string $status): void
{
    $daftarStatus = ["Diproses", "Selesai"];

    if (!in_array($status, $daftarStatus, true)) {
        throw new InvalidArgumentException("Status pesanan tidak valid.");
    }

    $stmt = $pdo->prepare(
        "UPDATE pesanan SET status = :status WHERE id = :id"
    );

    $stmt->execute([
        "status" => $status,
        "id" => $id
    ]);
}

// P11: Membuat pesan sukses untuk produk
function pesanStatusProduk(string $status, string $kode): string
{
    return match ($status) {
        "ditambah" => "Produk {$kode} berhasil ditambahkan.",
        "diubah"   => "Produk {$kode} berhasil diperbarui.",
        default    => "",
    };
}

// ---------------------------------------------------------------------
// DELETE PRODUK (P12 - HO-5)
// ---------------------------------------------------------------------

// Menghitung jumlah pesanan yang menggunakan produk tersebut.
function hitungPesananProduk(PDO $pdo, int $idProduk): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM pesanan WHERE id_produk = :id"
    );

    $stmt->execute(["id" => $idProduk]);

    return (int) $stmt->fetchColumn();
}

// Menghapus satu produk berdasarkan ID.
function hapusProduk(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare(
        "DELETE FROM produk WHERE id = :id"
    );

    $stmt->execute(["id" => $id]);

    return $stmt->rowCount() === 1;
}

// ---------------------------------------------------------------------
// DELETE KATEGORI (LATIHAN MANDIRI P12)
// ---------------------------------------------------------------------

// Menghitung jumlah produk dalam kategori.
function hitungProdukKategori(PDO $pdo, int $idKategori): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM produk WHERE id_kategori = :id"
    );

    $stmt->execute(["id" => $idKategori]);

    return (int) $stmt->fetchColumn();
}

// Mengambil satu kategori berdasarkan ID.
function ambilKategoriById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, nama FROM kategori WHERE id = :id"
    );

    $stmt->execute(["id" => $id]);

    $kategori = $stmt->fetch();

    return $kategori === false ? null : $kategori;
}

// Menghapus kategori berdasarkan ID.
function hapusKategori(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare(
        "DELETE FROM kategori WHERE id = :id"
    );

    $stmt->execute(["id" => $id]);

    return $stmt->rowCount() === 1;
}

