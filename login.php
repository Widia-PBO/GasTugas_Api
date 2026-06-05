<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header("Content-Type: application/json; charset=UTF-8");

include 'config/db.php';
$koneksi = getConnection();

$input = json_decode(file_get_contents("php://input"), true);
if ($input) {
    $_POST = $input;
}

$id_token = trim($_POST['id_token'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$nama = trim($_POST['nama'] ?? 'User');

// --- FUNGSI UNTUK MENGIRIM RESPON ---
function sendResponse($status, $message, $data = null)
{
    echo json_encode(["status" => $status, "message" => $message, "data" => $data]);
    exit;
}

// 1. SKENARIO: LOGIN GOOGLE
if (!empty($id_token)) {
    $stmt = $koneksi->prepare("SELECT * FROM users WHERE google_id = ?");
    $stmt->bind_param("s", $id_token);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        sendResponse(true, "Login Google Berhasil", $res->fetch_assoc());
    } else {
        // Daftar baru via Google dengan nilai default
        $inst = "Politeknik Negeri Indramayu";
        $prodi = "Sistem Informasi";
        $stmt_in = $koneksi->prepare("INSERT INTO users (nama, email, google_id, institusi, prodi) VALUES (?, ?, ?, ?, ?)");
        $stmt_in->bind_param("sssss", $nama, $email, $id_token, $inst, $prodi);
        $stmt_in->execute();

        $new_user = ["id_user" => $koneksi->insert_id, "nama" => $nama, "email" => $email, "institusi" => $inst, "prodi" => $prodi];
        sendResponse(true, "Daftar Google Berhasil", $new_user);
    }
}

// 2. SKENARIO: LOGIN MANUAL (Email & Password)
elseif (!empty($email) && !empty($password)) {
    $stmt = $koneksi->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res->fetch_assoc();

    if ($data && password_verify($password, $data['password'])) {
        sendResponse(true, "Login Berhasil", $data);
    } else {
        sendResponse(false, "Email atau Password salah");
    }
}

// 3. SKENARIO: AMBIL DATA BY EMAIL (Untuk sinkronisasi profil)
elseif (!empty($email)) {
    $stmt = $koneksi->prepare("SELECT id_user, nama, email, institusi, prodi FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res->fetch_assoc();

    if ($data) {
        sendResponse(true, "Data User Ditemukan", $data);
    } else {
        sendResponse(false, "User tidak ditemukan");
    }
} else {
    sendResponse(false, "Parameter tidak lengkap");
}
?>