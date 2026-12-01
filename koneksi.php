<?php
// Koneksi PHP ke MySQL (Laragon: user root, password kosong)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "helpdesk_school";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Supaya huruf Indonesia & simbol tidak rusak
mysqli_set_charset($conn, "utf8mb4");
?>
