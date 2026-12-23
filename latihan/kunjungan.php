<?php
session_start();

// ---------- Tombol reset ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $_SESSION = [];

    setcookie("jumlah_kunjungan", "", [
        "expires" => time() - 3600
    ]);

    header("Location: kunjungan.php", true, 303);
    exit;
}

// ---------- SESSION: data disimpan di SERVER ----------
$_SESSION["kunjungan"] = ($_SESSION["kunjungan"] ?? 0) + 1;

// ---------- COOKIE: data disimpan di BROWSER ----------
// $_COOKIE berisi nilai yang dikirim browser pada permintaan INI.
$kunjunganCookie = (int) ($_COOKIE["jumlah_kunjungan"] ?? 0) + 1;

setcookie("jumlah_kunjungan", (string) $kunjunganCookie, [
    "expires"  => time() + 60 * 60 * 24 * 7, // berlaku 7 hari
    "httponly" => true,
    "samesite" => "Lax",
]);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perbandingan Session dan Cookie</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f5f9;
            margin: 0;
            padding: 40px 20px;
        }

        .wadah {
            max-width: 750px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        h2 {
            color: #24244f;
            text-align: center;
        }

        .tabel {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        .tabel th,
        .tabel td {
            border: 1px solid #ddd;
            padding: 13px;
            text-align: left;
        }

        .tabel th {
            background: #24244f;
            color: white;
        }

        .tabel tr:nth-child(even) {
            background: #f5f5f5;
        }

        .info {
            background: #eef1ff;
            padding: 12px;
            border-radius: 5px;
            margin-top: 20px;
            word-break: break-all;
        }

        .tombol {
            display: inline-block;
            background: #24244f;
            color: white;
            padding: 11px 18px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 15px;
        }

        .tombol:hover {
            background: #41417a;
        }
    </style>
</head>

<body>

<div class="wadah">

    <h2>Pengujian Session vs Cookie</h2>

    <p>
        Halaman ini digunakan untuk membandingkan
        penyimpanan data menggunakan Session dan Cookie.
    </p>

    <table class="tabel">

        <tr>
            <th></th>
            <th>Session</th>
            <th>Cookie</th>
        </tr>

        <tr>
            <td>Jumlah kunjungan</td>
            <td><?= $_SESSION["kunjungan"] ?></td>
            <td><?= $kunjunganCookie ?></td>
        </tr>

        <tr>
            <td>Disimpan di</td>
            <td>Server (berkas sesi)</td>
            <td>Browser pengunjung</td>
        </tr>

        <tr>
            <td>Browser ditutup</td>
            <td>Mulai dari 1 lagi</td>
            <td>Tetap berlanjut (7 hari)</td>
        </tr>

    </table>

    <p class="info">
        Nomor sesi Anda:
        <code><?= htmlspecialchars(session_id()) ?></code>
    </p>

    <form method="post">
        <button type="submit" class="tombol">
            Reset Kunjungan
        </button>
    </form>

</div>

</body>
</html>
