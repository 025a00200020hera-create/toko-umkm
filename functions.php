<?php
declare(strict_types=1);

// functions.php - logika bisnis (tanpa HTML)

// 1. Mengubah angka menjadi format Rupiah
function formatRupiah(int $angka): string
{
    return "Rp" . number_format($angka, 0, ',', '.');
}

// 2. Menentukan status stok menggunakan match(true)
function statusStok(int $stok): string
{
    return match (true) {
        $stok === 0 => "Habis",
        $stok <= 5 => "Menipis",
        default => "Tersedia",
    };
}


// 3. Menentukan kelas CSS berdasarkan status stok
function kelasBadge(string $status): string
{
    return match ($status) {
        "Habis" => "badge badge--habis",
        "Menipis" => "badge badge--menipis",
        default => "badge badge--aman",
    };
}

// 4. Menghitung nilai seluruh stok produk
function hitungNilaiStok(array $produk): int
{
    $total = 0;

    foreach ($produk as $item) {
        $total += $item["harga"] * $item["stok"];
    }

    return $total;
}

// 5. Menyaring produk berdasarkan kategori
function filterKategori(array $produk, string $kategori): array
{
    if ($kategori === "Semua") {
        return $produk;
    }

    return array_filter(
        $produk,
        fn(array $p): bool => $p["kategori"] === $kategori
    );
}

// 6. Mengamankan teks sebelum ditampilkan ke HTML
function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

// 7. Menentukan label promosi berdasarkan harga
function labelPromo(int $harga): string
{
    return $harga >= 100_000 ? "Gratis Ongkir" : "";
}