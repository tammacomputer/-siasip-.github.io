<?php
// Atur zona waktu ke Indonesia agar pencatatan tanggal akurat (WIB)
date_default_timezone_set('Asia/Jakarta');

$host     = "localhost";
$user     = "root"; // Default username XAMPP
$password = "";     // Default password XAMPP (kosong)
$db       = "db_absensi";

// Melakukan koneksi ke database
$koneksi = mysqli_connect($host, $user, $password, $db);

// Menangani error koneksi (memakai format JSON agar aman jika diakses via API)
if (!$koneksi) {
    // Hindari membocorkan detail error koneksi secara gamblang ke layar (Information Disclosure prevention)
    $error_msg = "Koneksi database gagal. Silakan hubungi administrator.";
    if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        die(json_encode(["status" => "error", "msg" => $error_msg]));
    } else {
        die($error_msg);
    }
}
?>