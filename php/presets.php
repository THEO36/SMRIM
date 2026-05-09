<?php
header('Content-Type: application/json');
require 'db_connect.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // --- Fetch presets
    $res = $conn->query("SELECT reason FROM refund_presets ORDER BY id ASC");
    $presets = [];
    while ($row = $res->fetch_assoc()) {
        $presets[] = $row['reason'];
    }
    echo json_encode(['presets' => $presets]);
    exit;
}

if ($method === 'POST') {
    // --- Add new preset
    $data = json_decode(file_get_contents("php://input"), true);
    $reason = trim($data['reason'] ?? '');
    if ($reason === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Reason is required']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO refund_presets (reason) VALUES (?)");
    $stmt->bind_param("s", $reason);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Preset added']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to add preset']);
    }
    $stmt->close();
    exit;
}

if ($method === 'DELETE') {
    // --- Delete preset
    $data = json_decode(file_get_contents("php://input"), true);
    $reason = trim($data['reason'] ?? '');
    if ($reason === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Reason is required']);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM refund_presets WHERE reason = ?");
    $stmt->bind_param("s", $reason);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Preset deleted']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to delete preset']);
    }
    $stmt->close();
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>
