<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

// Ambil pesan flash sebelum memanggil header.php.
$flashLogin = ambilFlash();

// Jika sudah login, langsung menuju halaman admin.
if (adminLogin() !== null) {
    header("Location: index.php", true, 303);
    exit;
}

// Pengaturan batas percobaan login.
$batasPercobaan = 3;
$durasiBlokir = 60;

// Mengambil data percobaan login dari session.
if (!isset($_SESSION["login_gagal"])) {
    $_SESSION["login_gagal"] = 0;
}

if (!isset($_SESSION["login_diblokir_sampai"])) {
    $_SESSION["login_diblokir_sampai"] = 0;
}

// Memeriksa apakah waktu blokir sudah berakhir.
if (
    $_SESSION["login_diblokir_sampai"] > 0 &&
    time() >= $_SESSION["login_diblokir_sampai"]
) {
    $_SESSION["login_gagal"] = 0;
    $_SESSION["login_diblokir_sampai"] = 0;
}

// Mengambil username dari cookie.
$username = $_COOKIE[COOKIE_USERNAME] ?? "";
$ingat = $username !== "";
$pesanGagal = "";

// Menghitung sisa waktu blokir.
$sisaWaktu = max(
    0,
    $_SESSION["login_diblokir_sampai"] - time()
);

// Memproses form login.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if ($sisaWaktu > 0) {
        $pesanGagal = "Login diblokir. Coba lagi dalam {$sisaWaktu} detik.";
    } else {
        $username = trim((string) filter_input(INPUT_POST, "username"));
        $password = (string) filter_input(INPUT_POST, "password");
        $ingat = filter_input(INPUT_POST, "ingat") === "1";

        if ($username === "" || $password === "") {
            $pesanGagal = "Username dan password wajib diisi.";
        } else {
            $admin = cobaLogin($pdo, $username, $password);

            if ($admin === null) {
                $_SESSION["login_gagal"]++;

                if ($_SESSION["login_gagal"] >= $batasPercobaan) {
                    $_SESSION["login_diblokir_sampai"] = time() + $durasiBlokir;

                    $pesanGagal = "Terlalu banyak percobaan gagal. Login diblokir selama 60 detik.";
                } else {
                    $sisaPercobaan = $batasPercobaan - $_SESSION["login_gagal"];

                    $pesanGagal = "Username atau password salah. Sisa percobaan: {$sisaPercobaan} kali.";
                }
            } else {
                // Login berhasil, reset jumlah kegagalan.
                $_SESSION["login_gagal"] = 0;
                $_SESSION["login_diblokir_sampai"] = 0;

                simpanLogin($admin);

                if ($ingat) {
                    ingatUsername($admin["username"]);
                } else {
                    lupakanUsername();
                }

                setFlash("sukses", "Selamat datang, {$admin['nama']}.");

                header("Location: index.php", true, 303);
                exit;
            }
        }
    }
}

// Memeriksa pesan setelah logout.
$sudahKeluar = filter_input(INPUT_GET, "keluar") === "1";

// Memeriksa apakah sesi berakhir.
$sesiBerakhir = ($_GET["sesi"] ?? "") === "berakhir";

$judulHalaman = "Login Admin";
$menuAktif = "login";
$akar = "../";

require __DIR__ . "/../includes/header.php";
?>

<main class="wadah sangat-sempit">

    <h2>Login Admin</h2>

    <!-- Pesan sesi berakhir -->
    <?php if ($sesiBerakhir): ?>
        <p class="alert alert--peringatan">
            Sesi berakhir karena tidak ada aktivitas selama 30 menit.
            Silakan login kembali.
        </p>
    <?php endif; ?>

    <!-- Pesan flash -->
    <?php if (
        $flashLogin !== null &&
        in_array($flashLogin["jenis"], ["sukses", "gagal", "peringatan"], true)
    ): ?>
        <p class="alert alert--<?= e($flashLogin["jenis"]) ?>">
            <?= e($flashLogin["pesan"]) ?>
        </p>
    <?php endif; ?>

    <!-- Pesan setelah logout -->
    <?php if ($sudahKeluar): ?>
        <p class="alert alert--sukses">
            Anda sudah keluar. Sampai jumpa.
        </p>
    <?php endif; ?>

    <!-- Pesan kesalahan login -->
    <?php if ($pesanGagal !== ""): ?>
        <p class="alert alert--gagal">
            <?= e($pesanGagal) ?>
        </p>
    <?php endif; ?>

    <!-- Informasi waktu blokir -->
    <?php if ($sisaWaktu > 0): ?>
        <p class="info">
            Silakan tunggu <?= $sisaWaktu ?> detik sebelum mencoba login kembali.
        </p>
    <?php endif; ?>

    <!-- Form login -->
    <form action="login.php" method="post" class="form" novalidate>

        <div class="isian">
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                maxlength="30"
                autocomplete="username"
                value="<?= e($username) ?>"
                <?= $sisaWaktu > 0 ? "disabled" : "" ?>
            >
        </div>

        <div class="isian">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                <?= $sisaWaktu > 0 ? "disabled" : "" ?>
            >
        </div>

        <label class="centang">
            <input
                type="checkbox"
                name="ingat"
                value="1"
                <?= $ingat ? "checked" : "" ?>
                <?= $sisaWaktu > 0 ? "disabled" : "" ?>
            >
            Ingat username saya di komputer ini
        </label>

        <button
            type="submit"
            class="tombol"
            <?= $sisaWaktu > 0 ? "disabled" : "" ?>
        >
            Masuk
        </button>

    </form>

</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
