<?php
require_once __DIR__ . '/config/credentials.php';

function getFcmAccessToken()
{
    if (!file_exists(SERVICE_ACCOUNT_PATH)) {
        error_log("FCM DEBUG: File service-account.json tidak ditemukan di " . SERVICE_ACCOUNT_PATH);
        return null;
    }

    $serviceAccount = json_decode(file_get_contents(SERVICE_ACCOUNT_PATH), true);
    if (!$serviceAccount || !isset($serviceAccount["private_key"])) {
        error_log("FCM DEBUG: JSON invalid atau private_key hilang.");
        return null;
    }

    $now = time();
    $header = base64url_encode(json_encode(["alg" => "RS256", "typ" => "JWT"]));
    $claim = base64url_encode(json_encode([
        "iss" => $serviceAccount["client_email"],
        "scope" => "https://www.googleapis.com/auth/firebase.messaging",
        "aud" => "https://oauth2.googleapis.com/token",
        "iat" => $now,
        "exp" => $now + 3600
    ]));

    $signature = "";
    $privateKey = openssl_pkey_get_private($serviceAccount["private_key"]);
    openssl_sign("$header.$claim", $signature, $privateKey, "SHA256");
    $jwt = "$header.$claim." . base64url_encode($signature);

    $ch = curl_init("https://oauth2.googleapis.com/token");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(["grant_type" => "urn:ietf:params:oauth:grant-type:jwt-bearer", "assertion" => $jwt]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $resp = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return $resp["access_token"] ?? null;
}

function sendFcmNotification($fcmToken, $title, $body, $data = [])
{
    $accessToken = getFcmAccessToken();
    if (!$accessToken)
        return ["error" => "Gagal mendapatkan access token"];

    $payload = [
        "message" => [
            "token" => $fcmToken,
            "notification" => [
                "title" => $title,
                "body" => $body
            ],
            "android" => [
                "priority" => "HIGH",
                "notification" => [
                    "channel_id" => "high_importance_channel"
                ]
            ],
            "data" => array_map("strval", $data)
        ]
    ];

    $ch = curl_init("https://fcm.googleapis.com/v1/projects/" . FIREBASE_PROJECT_ID . "/messages:send");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => ["Authorization: Bearer $accessToken", "Content-Type: application/json"],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $result = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return $result;
}

function base64url_encode($data)
{
    return rtrim(strtr(base64_encode($data), "+/", "-"), "=");
}
?>