<?php
$host     = "localhost"; 
$username = "ifummiid_kelasc"; // Sesuaikan dengan username DB dari dosen kamu
$password = "pemweb_db_c"; // Masukkan password database dari dosen
$database = "ifummiid_kelasc"; // Sesuaikan dengan nama database dari dosen

// Membuat koneksi ke database server dosen
$conn = new mysqli($host, $username, $password, $database);

// Cek apakah koneksi berhasil atau gagal
if ($conn->connect_error) {
    // Jika lewat AJAX, kirim pesan error rapi agar tidak memicu HTTP 500
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Gagal koneksi ke database server: ' . $conn->connect_error]);
    exit();
}
?>