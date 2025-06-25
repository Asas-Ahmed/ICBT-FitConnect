<?php
require '../vendor/autoload.php';
require '../config/db.php';

$token = $_GET['code'] ?? '';

if (!$token) {
    exit('❌ No QR token provided.');
}

try {
    // Find the member by QR token
    $stmt = $pdo->prepare("SELECT * FROM member WHERE qr_token = ?");
    $stmt->execute([$token]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$member) {
        exit('❌ Invalid or expired QR code.');
    }

    $memberId = $member['member_id'];

    // Optional: prevent duplicate check-ins for same date
    $today = date('Y-m-d');
    $check = $pdo->prepare("SELECT * FROM attendance WHERE member_id = ? AND date = ?");
    $check->execute([$memberId, $today]);
    
    if ($check->rowCount() > 0) {
        exit("🔁 Already checked in today.");
    }

    // Insert attendance record
    $insert = $pdo->prepare("
        INSERT INTO attendance (member_id, date, status, check_in_time)
        VALUES (?, ?, 'Present', ?)
    ");
    $insert->execute([
        $memberId,
        $today,
        date('H:i:s')
    ]);

    echo "✅ Check-in successful!<br>";
    echo "👤 Member ID: $memberId<br>";
    echo "📅 Date: $today<br>";
    echo "🕒 Time: " . date('H:i:s');

} catch (PDOException $e) {
    error_log("Check-in error: " . $e->getMessage());
    exit("❌ An error occurred. Please try again.");
}
?>