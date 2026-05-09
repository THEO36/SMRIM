<?php
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

try {

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Invalid request.");
    }

    $request_id = intval($_POST['request_id'] ?? 0);
    $action     = $_POST['action'] ?? '';
    $reviewer_id = $_SESSION['user_id'] ?? null;

    if (!$request_id || !$reviewer_id) {
        throw new Exception("Unauthorized.");
    }

    if (!in_array($action, ['approve', 'reject'], true)) {
        throw new Exception("Invalid action.");
    }

    $conn->begin_transaction();

    // Get request
    $stmt = $conn->prepare("
        SELECT username, id_number, password_hash, role, profile_image
        FROM user_creation_requests
        WHERE id = ? AND status = 'pending'
        FOR UPDATE
    ");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Request not found.");
    }

    $request = $result->fetch_assoc();
    $stmt->close();

    if ($action === 'approve') {

        // Insert into user
        $insertUser = $conn->prepare("
            INSERT INTO user
            (username, id_number, password_hash, role, profile_image, is_verified, must_change_password)
            VALUES (?, ?, ?, ?, ?, 1, 1)
        ");
        $insertUser->bind_param(
            "sssss",
            $request['username'],
            $request['id_number'],
            $request['password_hash'],
            $request['role'],
            $request['profile_image']
        );
        $insertUser->execute();

        $new_user_id = $insertUser->insert_id;
        $insertUser->close();

        // Insert default permission
        $perm = $conn->prepare("
            INSERT INTO user_permissions (user_id, can_access_inventory)
            VALUES (?, 1)
        ");
        $perm->bind_param("i", $new_user_id);
        $perm->execute();
        $perm->close();

        $newStatus = 'approved';
        $actionText = 'User Approved';

    } else {

        $newStatus = 'rejected';
        $actionText = 'User Rejected';
    }

    // Update request
    $update = $conn->prepare("
        UPDATE user_creation_requests
        SET status = ?, reviewed_by = ?, reviewed_at = NOW()
        WHERE id = ?
    ");
    $update->bind_param("sii", $newStatus, $reviewer_id, $request_id);
    $update->execute();
    $update->close();

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Request processed successfully."
    ]);

} catch (Exception $e) {

    if ($conn->errno) {
        $conn->rollback();
    }

    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>