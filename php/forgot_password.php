<?php
header('Content-Type: application/json');
require_once "db_connect.php";

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Invalid request method.");
    }

    $data = json_decode(file_get_contents("php://input"), true);
    $login         = trim($data['login'] ?? '');
    $request_admin = $data['request_admin'] ?? false;

    if (!$login) throw new Exception("User identifier required.");
    if (!$request_admin) throw new Exception("No action specified.");

    // --- Find user ---
    $stmt = $conn->prepare("
        SELECT id, username, role
        FROM user
        WHERE username = ? OR id_number = ?
        LIMIT 1
    ");
    if (!$stmt) throw new Exception("Database error: " . $conn->error);

    $stmt->bind_param("ss", $login, $login);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) throw new Exception("User not found.");

    // --- Check if there's already a pending request ---
    $check_stmt = $conn->prepare("
        SELECT request_id 
        FROM password_reset_requests
        WHERE target_user_id = ? AND status = 'pending'
        LIMIT 1
    ");
    $check_stmt->bind_param("i", $user['id']);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        $check_stmt->close();
        throw new Exception("You already have a pending password reset request. Please wait for admin approval.");
    }
    $check_stmt->close();

    // --- Insert new password reset request ---
    $stmt = $conn->prepare("
        INSERT INTO password_reset_requests (requester_id, target_user_id, status, created_at)
        VALUES (?, ?, 'pending', NOW())
    ");
    if (!$stmt) throw new Exception("Database error: " . $conn->error);

    $stmt->bind_param("ii", $user['id'], $user['id']);
    $stmt->execute();
    $reset_request_id = $stmt->insert_id;
    $stmt->close();

    // --- Notify all admins ---
    $admins = $conn->query("SELECT id FROM user WHERE role = 'admin'");

    $notif_stmt = $conn->prepare("
        INSERT INTO notification (user_id, message, is_read, created_at)
        VALUES (?, ?, 0, NOW())
    ");
    if (!$notif_stmt) throw new Exception("Database error: " . $conn->error);

    $message = "User {$user['username']} ({$user['role']}) has requested a password reset.";
    while ($admin = $admins->fetch_assoc()) {
        $notif_stmt->bind_param("is", $admin['id'], $message);
        $notif_stmt->execute();
    }

    // --- Notify the requester ---
    $user_message = "Your password reset request has been submitted to the admin.";
    $notif_stmt->bind_param("is", $user['id'], $user_message);
    $notif_stmt->execute();
    $notif_stmt->close();

    // --- History log ---
    $details = [
        'requester' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role']
        ],
        'reset_request_id' => $reset_request_id,
        'status' => 'pending'
    ];
    $detailsJson = json_encode($details, JSON_UNESCAPED_UNICODE);

    $hstmt = $conn->prepare("
        INSERT INTO history_log (user_id, action, table_name, record_id, details, created_at)
        VALUES (?, 'Password Reset Requested', 'password_reset_requests', ?, ?, NOW())
    ");
    $hstmt->bind_param("iis", $user['id'], $reset_request_id, $detailsJson);
    $hstmt->execute();
    $hstmt->close();

    echo json_encode([
        "status" => "success",
        "message" => "Password reset request submitted. Admins have been notified."
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        "status"  => "error",
        "message" => $e->getMessage()
    ]);
}
?>
