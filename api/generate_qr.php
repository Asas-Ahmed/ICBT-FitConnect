<?php
require_once '../vendor/autoload.php';
$db = require '../config/db.php';  // your PDO connection file

use chillerlan\QRCode\{QRCode, QROptions};

// Get user_id from query string
$user_id = $_GET['user_id'] ?? null;
if (!$user_id) {
    http_response_code(400);
    exit('Missing user_id');
}

// Fetch member from DB
$stmt = $db->prepare("SELECT * FROM member WHERE user_id = ?");
$stmt->execute([$user_id]);
$member = $stmt->fetch();

if (!$member) {
    http_response_code(404);
    exit('Member not found');
}

// Check or generate qr_token
$qr_token = $member['qr_token'] ?? null;

if (!$qr_token) {
    $qr_token = bin2hex(random_bytes(16));  // generate a 32 char hex token
    $update = $db->prepare("UPDATE member SET qr_token = ? WHERE user_id = ?");
    $update->execute([$qr_token, $user_id]);
}

// Set header for PNG image output
header('Content-Type: image/png');

// Configure QR code options
$options = new QROptions([
    'version'      => 7,
    'outputType'   => QRCode::OUTPUT_IMAGE_PNG,
    'outputBase64' => false,
]);

// Generate and output QR code
$qrcode = new QRCode($options);
echo $qrcode->render($qr_token);
?>