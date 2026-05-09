<?php
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

try {

    $stmt = $conn->prepare("
        SELECT id, username, role, profile_image, created_at
        FROM user_creation_requests
        WHERE status = 'pending'
        ORDER BY created_at DESC
    ");

    $stmt->execute();
    $result = $stmt->get_result();

    $requests = [];

    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }

    echo json_encode([
        "status" => "success",
        "data" => $requests
    ]);

} catch (Exception $e) {

    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>