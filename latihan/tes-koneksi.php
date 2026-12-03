<?php
declare(strict_types=1);

// tes-koneksi.php - HO-4: memastikan PHP bisa terhubung ke MySQL

$dsn = "mysql:host=localhost;dbname=toko_umkm;charset=utf8mb4";
$user = "root";
$pass = "1234";

echo "<pre>";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "Koneksi BERHASIL\n";

    $jumlah = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
    echo "Jumlah produk: {$jumlah}\n\n";

    $baris = $pdo->query("SELECT kode, nama, harga FROM produk ORDER BY kode LIMIT 3")->fetchAll();
    print_r($baris);

} catch (PDOException $e) {
    echo "Koneksi GAGAL\n";
    echo "Pesan: " . htmlspecialchars($e->getMessage()) . "\n";
}

echo "</pre>";