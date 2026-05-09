<?php
session_start(); // Start session at the top

// Force JSON response
header('Content-Type: application/json');

// Include DB connection
require_once "db_connect.php"; // must define $conn = new mysqli(...)

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Invalid request method.");
    }

    // Get JSON payload
    $data = json_decode(file_get_contents("php://input"), true);

    $login = trim($data['login'] ?? '');
    $password = $data['password'] ?? '';

    if (!$login || !$password) {
        throw new Exception("Username/ID and password are required.");
    }

    // Prepare SQL: login by username OR id_number
    $stmt = $conn->prepare("
        SELECT id, username, id_number, password_hash, role, must_change_password 
        FROM user 
        WHERE username = ? OR id_number = ? 
        LIMIT 1
    ");
    if (!$stmt) {
        throw new Exception("Database error: " . $conn->error);
    }

    $stmt->bind_param("ss", $login, $login);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) {
        throw new Exception("Invalid login credentials.");
    }

    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        throw new Exception("Invalid login credentials.");
    }

    // Check if user must change password
    if ((int)$user['must_change_password'] === 1) {
        echo json_encode([
            "status"  => "warning",
            "message" => "You must change your password before continuing."
        ]);
        exit;
    }

    // Store user info in session
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];

   // ✅ Log login to history_log (only for admin visibility)
$details = json_encode([
    'user_id'   => $user['id'],
    'username'  => $user['username'],
    'id_number' => $user['id_number'],  // added id_number
    'role'      => $user['role'],
    'login_time'=> date('Y-m-d H:i:s')
], JSON_UNESCAPED_UNICODE);

$log_stmt = $conn->prepare("
    INSERT INTO history_log (user_id, action, table_name, record_id, details)
    VALUES (?, 'User Login', 'user', ?, ?)
");
$log_stmt->bind_param("iis", $user['id'], $user['id'], $details);
$log_stmt->execute();
$log_stmt->close();

    // ✅ Success response
    echo json_encode([
        "status"   => "success",
        "message"  => "Login successful.",
        "role"     => $user['role'],
        "user_id"  => $user['id'],
        "username" => $user['username']
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        "status"  => "error",
        "message" => $e->getMessage()
    ]);
}
