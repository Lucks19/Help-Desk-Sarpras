<?php
// Penjaga halaman: include file ini di paling atas halaman yang butuh login.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah pengguna sudah login
if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {
    header("Location: login.php?error=unauthorized");
    exit;
}

// Proteksi role: hanya role yang ada di daftar boleh masuk
function check_role($allowed_roles = []) {
    if (!in_array($_SESSION['role'], $allowed_roles, true)) {
        http_response_code(403);
        echo "Akses ditolak! Anda tidak memiliki izin untuk mengakses halaman ini.";
        echo ' <a href="logout.php">Keluar</a>';
        exit;
    }
}

// Pengaman tampilan: ubah karakter berbahaya jadi aman sebelum di-echo ke HTML
function e($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Cara menampilkan pengguna. Pelapor ANONIM (1 akun dipakai banyak orang): namanya tidak ditampilkan.
function tampil_user($nama, $role) {
    if ($role === 'pelapor') {
        return 'Pelapor';
    }
    return $nama . ' (' . label_role($role) . ')';
}

// Nama role yang enak dibaca
function label_role($role) {
    $daftar = [
        'admin'          => 'Admin',
        'pelapor'        => 'Pelapor (Siswa/Guru)',
        'teknisi'        => 'Teknisi',
        'kepala_sarpras' => 'Kepala Sarpras',
    ];
    return $daftar[$role] ?? $role;
}
?>
