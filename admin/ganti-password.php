<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";
wajibLogin();

$judulHalaman = "Ganti Password";
$menuAktif = "password";
$akar = "../";

$kesalahan = [];
$input = [
    "password_lama" => "",
    "password_baru" => "",
    "konfirmasi_password" => "",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $passwordLama = $_POST["password_lama"] ?? "";
    $passwordBaru = $_POST["password_baru"] ?? "";
    $konfirmasiPassword = $_POST["konfirmasi_password"] ?? "";

    $idAdmin = (int) $_SESSION["admin"]["id"];

    $stmt = $pdo->prepare(
        "SELECT password_hash FROM admin WHERE id = :id"
    );
    $stmt->execute(["id" => $idAdmin]);
    $admin = $stmt->fetch();

    if (
        $admin === false ||
        !password_verify($passwordLama, $admin["password_hash"])
    ) {
        $kesalahan["password_lama"] = "Password lama yang dimasukkan salah.";
    }

    if (strlen($passwordBaru) < 8) {
        $kesalahan["password_baru"] = "Password baru minimal 8 karakter.";
    }

    if ($passwordBaru !== $konfirmasiPassword) {
        $kesalahan["konfirmasi_password"] = "Konfirmasi password tidak sama.";
    }

    if (count($kesalahan) === 0) {
        $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "UPDATE admin SET password_hash = :hash WHERE id = :id"
        );

        $stmt->execute([
            "hash" => $hashBaru,
            "id" => $idAdmin,
        ]);

        setFlash("sukses", "Password berhasil diperbarui.");
        header("Location: index.php", true, 303);
        exit;
    }
}

require __DIR__ . "/../includes/header.php";
?>

<main class="wadah">
    <section class="sempit" style="margin: 30px auto; padding: 25px; background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08);">

        <h2 style="margin-top: 0;">Ganti Password Admin</h2>

        <p style="color: #666;">
            Perbarui password akun admin untuk menjaga keamanan akun.
        </p>

        <?php if (!empty($kesalahan)): ?>
            <div class="alert alert--gagal">
                <ul>
                    <?php foreach ($kesalahan as $pesan): ?>
                        <li><?= e($pesan) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="ganti-password.php">

            <div class="field">
                <label for="password_lama">Password Lama</label>
                <input
                    type="password"
                    id="password_lama"
                    name="password_lama"
                    placeholder="Masukkan password lama"
                    required
                >
            </div>

            <div class="field">
                <label for="password_baru">Password Baru</label>
                <input
                    type="password"
                    id="password_baru"
                    name="password_baru"
                    placeholder="Minimal 8 karakter"
                    minlength="8"
                    required
                >
            </div>

            <div class="field">
                <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                <input
                    type="password"
                    id="konfirmasi_password"
                    name="konfirmasi_password"
                    placeholder="Ulangi password baru"
                    minlength="8"
                    required
                >
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px;">
                <button type="submit" class="tombol">
                    Simpan Password
                </button>

                <a href="index.php" class="tombol tombol--sekunder">
                    Kembali
                </a>
            </div>

        </form>
    </section>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
