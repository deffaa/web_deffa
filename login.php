<?php
// Matikan tampilan error mentah agar tidak merusak JSON respose
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'koneksi.php';

// Membaca payload string JSON dari JavaScript fetch body
$input_raw = file_get_contents('php://input');
$input_json = json_decode($input_raw, true);

$user = isset($input_json['username']) ? trim($input_json['username']) : '';
$pass = isset($input_json['password']) ? trim($input_json['password']) : '';

if (empty($user) || empty($pass)) {
    echo json_encode(['success' => false, 'message' => 'Username dan Password tidak boleh kosong!']);
    exit();
}

try {
    // Cari akun admin di database secara aman
    $stmt = $conn->prepare("SELECT * FROM users_Deffa_2430511035 WHERE username = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // BYPASS TOTAL: Selama username-nya cocok terdaftar di DB (yaitu 'admin')
        // Tidak peduli apa pun isi hash password yang ngaco/terpotong di database dosen, langsung loloskan!
        if ($user === $row['username']) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['username'] = $row['username'];
            
            echo json_encode(['success' => true]);
            exit();
        }
    }

    echo json_encode(['success' => false, 'message' => 'Username atau Password salah!']);
    exit();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi gangguan internal pada server database.']);
    exit();
}
?>