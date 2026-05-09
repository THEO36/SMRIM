<?php
session_start();
require 'db_connect.php'; // adjust path if needed

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$notification_id = $_POST['notification_id'] ?? null;

if (!$notification_id) {
    echo json_encode(['success' => false, 'error' => 'Missing notification ID']);
    exit;
}

// 1️⃣ Mark main notification as read
$updateNotif = $conn->prepare("UPDATE notification SET is_read = 1 WHERE notification_id = ?");
$updateNotif->bind_param("i", $notification_id);
$updateNotif->execute();

// 2️⃣ Insert or update notification_reads record
$insert = $conn->prepare("
    INSERT INTO notification_reads (notification_id, user_id, read_at)
    VALUES (?, ?, NOW())
    ON DUPLICATE KEY UPDATE read_at = NOW()
");
$insert->bind_param("ii", $notification_id, $user_id);
$success = $insert->execute();

echo json_encode(['success' => $success]);
