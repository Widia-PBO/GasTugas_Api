<?php
error_reporting(0);
header("Content-Type: application/json; charset=UTF-8");

include 'config/db.php';
$koneksi = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $institusi = (!empty($_POST['institusi'])) ? $_POST['institusi'] : 'Politeknik Negeri Indramayu';
    $prodi = (!empty($_POST['prodi'])) ? $_POST['prodi'] : 'Sistem Informasi';

    if (empty($nama) || empty($email) || empty($password)) {
        echo json_encode(["status" => false, "message" => "Data wajib diisi!"]);
        exit();
    }

    $passHash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $koneksi->prepare("INSERT INTO users (nama, email, password, institusi, prodi) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $nama, $email, $passHash, $institusi, $prodi);

    if ($stmt->execute()) {
        echo json_encode(["status" => true, "message" => "Registrasi berhasil!"]);
    } else {
        $msg = ($koneksi->errno == 1062) ? "Email sudah terdaftar!" : "Gagal: " . $koneksi->error;
        echo json_encode(["status" => false, "message" => $msg]);
    }
    $stmt->close();
}
?>