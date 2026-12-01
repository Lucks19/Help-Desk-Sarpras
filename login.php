<?php
session_start();
require_once 'koneksi.php';

// Tiap role punya dashboard sendiri
function halaman_dashboard($role) {
    $tujuan = [
        'admin'          => 'dashboard_admin.php',
        'pelapor'        => 'dashboard_pelapor.php',
        'teknisi'        => 'dashboard_teknisi.php',
        'kepala_sarpras' => 'dashboard_sarpras.php',
    ];
    return $tujuan[$role] ?? 'login.php';
}

// Kalau sudah login, tidak perlu login lagi
if (isset($_SESSION['id_user'], $_SESSION['role'])) {
    header("Location: " . halaman_dashboard($_SESSION['role']));
    exit;
}

$error = "";

if (isset($_GET['error']) && $_GET['error'] === 'unauthorized') {
    $error = "Silakan login terlebih dahulu.";
}

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Prepared statement: input user tidak dimasukkan langsung ke SQL (aman dari SQL injection)
    $stmt = mysqli_prepare($conn,
        "SELECT id_user, username, password, nama_lengkap, role
         FROM users WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row    = mysqli_fetch_assoc($result);

    // Cocokkan password dengan hash di database
    if ($row && password_verify($password, $row['password'])) {
        session_regenerate_id(true); // ganti ID session supaya lebih aman

        $_SESSION['id_user']      = $row['id_user'];
        $_SESSION['username']     = $row['username'];
        $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
        $_SESSION['role']         = $row['role'];

        // Redirect berdasarkan role pengguna
        header("Location: " . halaman_dashboard($row['role']));
        exit;
    }

    // Pesan sengaja dibuat umum, tidak membocorkan mana yang salah
    $error = "Username atau password salah.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - HelpDeskSarpras</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="halaman-login">
    <div class="panggung">
        <!-- KIRI: logo (bayangan blur di belakang + logo jelas di depan) -->
        <div class="sisi-logo">
            <img class="logo-bayangan" src="img/logo_smk_latar.png" alt="" aria-hidden="true">
            <img class="logo-depan" src="img/logo_smk_latar.png" alt="Logo SMK Negeri 1 Depok">
        </div>

    <!-- KANAN: kartu login -->
    <main class="kartu-login">
        <h1>HelpDeskSarpras</h1>
        <p class="sub">Sistem Helpdesk Pengaduan &amp; Layanan Servis Fasilitas Sekolah</p>

        <?php if ($error !== ""): ?>
            <div class="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit" name="login">LOGIN</button>
        </form>
    </main>
    </div>
</body>
</html>
