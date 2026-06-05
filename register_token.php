<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => false, "message" => "Method not allowed"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$id_user = trim($input["id_user"] ?? "");
$fcm_token = trim($input["fcm_token"] ?? "");

if (empty($id_user) || empty($fcm_token)) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "id_user dan fcm_token wajib diisi"]);
    exit;
}

$koneksi = getConnection();

$stmt = $koneksi->prepare(
    "INSERT INTO fcm_tokens (id_user, token) 
     VALUES (?, ?) 
     ON DUPLICATE KEY UPDATE token = VALUES(token)"
);
$stmt->bind_param("is", $id_user, $fcm_token);

if ($stmt->execute()) {
    echo json_encode(["status" => true, "message" => "Token FCM berhasil disimpan"]);
} else {
    http_response_code(500);
    echo json_encode(["status" => false, "message" => "Gagal menyimpan: " . $koneksi->error]);
}

$stmt->close();
$koneksi->close();
?>