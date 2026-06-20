<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Bersihkan spasi tak terlihat pada ID
    $id = isset($_POST['id']) ? trim($_POST['id']) : '';
    $nik = $_POST['nik'];
    $nama = $_POST['nama'];
    $tanda_tangan = $_POST['tanda_tangan'];

    // JIKA ID KOSONG, BUKAN ANGKA, ATAU BERNILAI ANGIN (backtick/kosong) -> TAMBAH DATA BARU
    if (empty($id) || !is_numeric($id) || $id === '`') {
        
        // 1. TAMBAH DATA BARU
        $stmt = $conn->prepare("INSERT INTO warga_Deffa_2430511035 (nik, nama_lengkap, tanda_tangan) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nik, $nama, $tanda_tangan);
        $stmt->execute();
        $warga_id = $stmt->insert_id; // Mengambil ID Auto Increment murni dari MySQL
        $stmt->close();

        // 2. PROSES UPLOAD FILE DATA BARU
        if (!empty($_FILES['files']['name'][0])) {
            $target_dir = "uploads/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            foreach ($_FILES['files']['name'] as $key => $val) {
                $file_name = $_FILES['files']['name'][$key];
                $file_tmp  = $_FILES['files']['tmp_name'][$key];
                $file_error = $_FILES['files']['error'][$key];
                
                if ($file_error === UPLOAD_ERR_OK && !empty($file_name)) {
                    $nama_file_baru = time() . "_" . basename($file_name);
                    $target_path = $target_dir . $nama_file_baru;
                    
                    if (move_uploaded_file($file_tmp, $target_path)) {
                        $stmt_file = $conn->prepare("INSERT INTO warga_files_Deffa_2430511035 (warga_id, file_name, file_path) VALUES (?, ?, ?)");
                        $stmt_file->bind_param("iss", $warga_id, $file_name, $target_path);
                        $stmt_file->execute();
                        $stmt_file->close();
                    }
                }
            }
        }
    } else {
        // ==========================================================
        // PROSES EDIT DATA (ID MERUPAKAN ANGKA VALID)
        // ==========================================================
        
        // 1. Update data dasar (NIK & Nama)
        if (!empty($tanda_tangan)) {
            $stmt = $conn->prepare("UPDATE warga_Deffa_2430511035 SET nik = ?, nama_lengkap = ?, tanda_tangan = ? WHERE id = ?");
            $stmt->bind_param("sssi", $nik, $nama, $tanda_tangan, $id);
        } else {
            $stmt = $conn->prepare("UPDATE warga_Deffa_2430511035 SET nik = ?, nama_lengkap = ? WHERE id = ?");
            $stmt->bind_param("ssi", $nik, $nama, $id);
        }
        $stmt->execute();
        $stmt->close();

        // 2. PROSES EDIT/GANTI FILE (Jika user mengunggah file baru saat edit)
        if (!empty($_FILES['files']['name'][0])) {
            $target_dir = "uploads/";
            
            foreach ($_FILES['files']['name'] as $key => $val) {
                $file_name = $_FILES['files']['name'][$key];
                $file_tmp  = $_FILES['files']['tmp_name'][$key];
                $file_error = $_FILES['files']['error'][$key];
                
                if ($file_error === UPLOAD_ERR_OK && !empty($file_name)) {
                    $nama_file_baru = time() . "_" . basename($file_name);
                    $target_path = $target_dir . $nama_file_baru;
                    
                    if (move_uploaded_file($file_tmp, $target_path)) {
                        // Cek apakah data warga ini sebelumnya sudah punya file atau belum
                        $cek_file = $conn->prepare("SELECT id FROM warga_files_Deffa_2430511035 WHERE warga_id = ?");
                        $cek_file->bind_param("i", $id);
                        $cek_file->execute();
                        $res_file = $cek_file->get_result();
                        $cek_file->close();

                        if ($res_file->num_rows > 0) {
                            // Jika sudah ada file lama, timpa/update path-nya ke file baru
                            $stmt_file = $conn->prepare("UPDATE warga_files_Deffa_2430511035 SET file_name = ?, file_path = ? WHERE warga_id = ?");
                            $stmt_file->bind_param("ssi", $file_name, $target_path, $id);
                        } else {
                            // Jika sebelumnya kosong ("Tidak ada file"), buat record baru
                            $stmt_file = $conn->prepare("INSERT INTO warga_files_Deffa_2430511035 (warga_id, file_name, file_path) VALUES (?, ?, ?)");
                            $stmt_file->bind_param("iss", $id, $file_name, $target_path);
                        }
                        $stmt_file->execute();
                        $stmt_file->close();
                    }
                }
            }
        }
    }

    header("Location: index.php?status=success");
    exit();
}

// Pastikan ID dikirim dengan aman
$id = $_GET['id'] ?? $_POST['id'] ?? null;

if ($id) {
    // 1. HAPUS TERLEBIH DAHULU SEMUA BERKAS TERKAIT DI TABEL FILES
    // Ini agar jumlah "Total Dokumen" ikut berkurang di dashboard
    $conn->query("DELETE FROM warga_files_Deffa_2430511035 WHERE warga_id = '$id'");

    // 2. BARU HAPUS DATA WARGA DI TABEL UTAMA
    $query_hapus_warga = $conn->query("DELETE FROM warga_Deffa_2430511035 WHERE id = '$id'");

    if ($query_hapus_warga) {
        // Alihkan kembali ke index setelah berhasil
        header("Location: index.php");
        exit();
    } else {
        echo "Gagal menghapus data warga: " . $conn->error;
    }
}