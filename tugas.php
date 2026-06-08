<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/credentials.php';
require_once __DIR__ . '/fcm_helper.php';

$koneksi = getConnection();
$aksi = $_GET['aksi'] ?? '';
$input = json_decode(file_get_contents("php://input"), true) ?? $_POST;

// ===================================================================
// 1. READ: AMBIL DATA TUGAS
// ===================================================================
if ($aksi === 'read' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $id_user = $_GET['id_user'] ?? '';
    if (empty($id_user)) {
        echo json_encode(["status" => false, "message" => "ID User kosong"]);
        exit;
    }

    $stmt = $koneksi->prepare("SELECT * FROM tugas WHERE id_user=? ORDER BY deadline ASC");
    $stmt->bind_param("i", $id_user);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(["status" => true, "data" => $result]);
    $stmt->close();
}

// ===================================================================
// 2. CREATE: TAMBAH TUGAS
// ===================================================================
elseif ($aksi === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user = $input['id_user'] ?? '';
    $judul = $input['judul'] ?? '';
    $matkul = $input['mata_kuliah'] ?? '';
    $deadline = $input['deadline'] ?? '';
    $deskripsi = $input['deskripsi'] ?? '';
    $status = $input['status'] ?? 'Belum dikerjakan';

    $stmt = $koneksi->prepare("INSERT INTO tugas (id_user, judul, mata_kuliah, deadline, deskripsi, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $id_user, $judul, $matkul, $deadline, $deskripsi, $status);

    if ($stmt->execute()) {
        echo json_encode(["status" => true, "message" => "Tugas berhasil ditambahkan"]);
    } else {
        echo json_encode(["status" => false, "message" => "Gagal: " . $koneksi->error]);
    }
    $stmt->close();
}

// ===================================================================
// 3. UPDATE: PERBARUI TUGAS + KIRIM NOTIFIKASI
// ===================================================================
elseif ($aksi === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_tugas = $input['id_tugas'] ?? '';
    $judul = $input['judul'] ?? '';
    $matkul = $input['mata_kuliah'] ?? '';
    $deadline = $input['deadline'] ?? '';
    $deskripsi = $input['deskripsi'] ?? '';
    $status = $input['status'] ?? '';

    if (empty($id_tugas)) {
        echo json_encode(["status" => false, "message" => "id_tugas wajib diisi"]);
        exit;
    }

    $stmt = $koneksi->prepare("UPDATE tugas SET judul=?, mata_kuliah=?, deadline=?, deskripsi=?, status=? WHERE id_tugas=?");
    $stmt->bind_param("sssssi", $judul, $matkul, $deadline, $deskripsi, $status, $id_tugas);

    if ($stmt->execute()) {
        error_log("Update tugas sukses. Mencari token untuk ID Tugas: " . $id_tugas);

        $query_get_token = "SELECT f.token 
                            FROM fcm_tokens f 
                            JOIN tugas t ON f.id_user = t.id_user 
                            WHERE t.id_tugas = ? LIMIT 1";

        $stmt_token = $koneksi->prepare($query_get_token);
        $stmt_token->bind_param("i", $id_tugas);
        $stmt_token->execute();
        $data_token = $stmt_token->get_result()->fetch_assoc();
        $stmt_token->close();

        if ($data_token && !empty($data_token['token'])) {
            error_log("Token ditemukan: " . $data_token['token']);
            $fcmResult = sendFcmNotification($data_token['token'], "Update Tugas: $judul", "Status: $status", ["id_tugas" => (string) $id_tugas]);
            error_log("Hasil FCM: " . json_encode($fcmResult));
        } else {
            error_log("Token tidak ditemukan untuk ID Tugas: " . $id_tugas);
        }

        echo json_encode(["status" => true, "message" => "Tugas berhasil diperbarui!"]);
    } else {
        echo json_encode(["status" => false, "message" => "Update Gagal: " . $stmt->error]);
    }
    $stmt->close();
}

// 4. DELETE: HAPUS TUGAS
elseif ($aksi === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_tugas = $input['id_tugas'] ?? '';

    if (empty($id_tugas)) {
        echo json_encode(["status" => false, "message" => "id_tugas wajib diisi"]);
        exit;
    }

    $stmt = $koneksi->prepare("DELETE FROM tugas WHERE id_tugas=?");
    $stmt->bind_param("i", $id_tugas);

    if ($stmt->execute()) {
        echo json_encode(["status" => true, "message" => "Tugas berhasil dihapus"]);
    } else {
        echo json_encode(["status" => false, "message" => "Hapus Gagal: " . $stmt->error]);
    }
    $stmt->close();
}

$koneksi->close();
?>