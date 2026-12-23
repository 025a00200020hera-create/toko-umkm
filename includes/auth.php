<?php
declare(strict_types=1);

// =====================================================================
// includes/auth.php - login, logout, proteksi halaman,
// dan pesan flash.
// =====================================================================

const COOKIE_USERNAME = "ingat_username";
const BATAS_SESI = 30 * 60;

// ---------------------------------------------------------------------
// Pesan flash
// ---------------------------------------------------------------------

function setFlash(string $jenis, string $pesan): void
{
    $_SESSION["flash"] = [
        "jenis" => $jenis,
        "pesan" => $pesan
    ];
}

function ambilFlash(): ?array
{
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);

    return $flash;
}

// ---------------------------------------------------------------------
// Login
// ---------------------------------------------------------------------

function cariAdminByUsername(PDO $pdo, string $username): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, username, password_hash, nama
         FROM admin
         WHERE username = :username"
    );

    $stmt->execute(["username" => $username]);
    $admin = $stmt->fetch();

    return $admin === false ? null : $admin;
}

function cobaLogin(PDO $pdo, string $username, string $password): ?array
{
    $admin = cariAdminByUsername($pdo, $username);

    if (
        $admin === null ||
        !password_verify($password, $admin["password_hash"])
    ) {
        return null;
    }

    return $admin;
}

function simpanLogin(array $admin): void
{
    session_regenerate_id(true);

    $_SESSION["admin"] = [
        "id"       => (int) $admin["id"],
        "username" => $admin["username"],
        "nama"     => $admin["nama"],
    ];

    $_SESSION["terakhir_aktif"] = time();
}

function adminLogin(): ?array
{
    return $_SESSION["admin"] ?? null;
}

// ---------------------------------------------------------------------
// Logout
// ---------------------------------------------------------------------

function keluar(): void
{
    $_SESSION = [];

    $p = session_get_cookie_params();

    setcookie(session_name(), "", [
        "expires" => time() - 3600,
        "path" => $p["path"],
        "httponly" => true,
        "samesite" => "Lax",
    ]);

    session_destroy();
}

// ---------------------------------------------------------------------
// Cookie ingat username
// ---------------------------------------------------------------------

function ingatUsername(string $username): void
{
    setcookie(COOKIE_USERNAME, $username, [
        "expires" => time() + 60 * 60 * 24 * 30,
        "path" => "/",
        "httponly" => true,
        "samesite" => "Lax",
    ]);
}

function lupakanUsername(): void
{
    setcookie(COOKIE_USERNAME, "", [
        "expires" => time() - 3600,
        "path" => "/"
    ]);
}

// ---------------------------------------------------------------------
// Proteksi halaman admin dan session expiry
// ---------------------------------------------------------------------


function wajibLogin(): void
{
    // Memeriksa apakah admin sudah login.
    if (adminLogin() === null) {
        header("Location: login.php", true, 303);
        exit;
    }

    // Mengambil waktu aktivitas terakhir.
    $terakhirAktif = (int) ($_SESSION["terakhir_aktif"] ?? time());

    // Memeriksa apakah sesi sudah melewati 30 menit.
    if (time() - $terakhirAktif > BATAS_SESI) {

        // Menghapus data login admin.
        unset($_SESSION["admin"]);
        unset($_SESSION["terakhir_aktif"]);

        // Mengganti ID sesi.
        session_regenerate_id(true);

        // Mengarahkan ke login dengan penanda sesi berakhir.
        header("Location: login.php?sesi=berakhir", true, 303);
        exit;
    }

    // Memperbarui waktu aktivitas terakhir.
    $_SESSION["terakhir_aktif"] = time();
}

