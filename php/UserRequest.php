<?php
session_start();
session_regenerate_id(true); // 🔒 Prevent session fixation

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

header('Content-Type: application/json');
require_once 'db_connect.php';

try {

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Invalid request method.");
    }

    /* =========================
       SANITIZE & VALIDATE INPUT
    ========================== */
    $username  = trim($_POST['username'] ?? '');
    $role      = $_POST['role'] ?? '';
    $id_number = trim($_POST['id_number'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (!$username || !$role || !$id_number || !$password) {
        throw new Exception("All fields are required.");
    }

    // 🔒 Length Limits (Prevent Abuse / Buffer Attacks)
    if (strlen($username) > 50 || strlen($id_number) > 20 || strlen($password) > 255) {
        throw new Exception("Input exceeds allowed length.");
    }

    // 🔒 Username format validation (letters, numbers, underscore only)
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        throw new Exception("Username can only contain letters, numbers, and underscores.");
    }

    // 🔒 ID number validation (numbers only, max 10)
    if (!preg_match('/^[0-9]{1,10}$/', $id_number)) {
        throw new Exception("Invalid ID number format.");
    }

    /* =========================
       ROLE VALIDATION
    ========================== */
    $allowed_roles = ['staff', 'admin'];
    if (!in_array($role, $allowed_roles, true)) {
        throw new Exception("Invalid role selected.");
    }

    /* =========================
       PASSWORD STRENGTH VALIDATION
    ========================== */
    if (
        strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password)
    ) {
        throw new Exception(
            "Password must be at least 8 characters and include uppercase, lowercase, and a number."
        );
    }

    /* =========================
       DUPLICATE CHECK (MAIN USER TABLE)
    ========================== */
    $checkUser = $conn->prepare("
        SELECT id FROM user 
        WHERE username = ? OR id_number = ?
    ");
    $checkUser->bind_param("ss", $username, $id_number);
    $checkUser->execute();
    $checkUser->store_result();

    if ($checkUser->num_rows > 0) {
        $checkUser->close();
        throw new Exception("Username or ID number already exists.");
    }
    $checkUser->close();

    /* =========================
       DUPLICATE CHECK (PENDING REQUESTS)
    ========================== */
    $checkPending = $conn->prepare("
        SELECT id FROM user_creation_requests
        WHERE (username = ? OR id_number = ?)
        AND status = 'pending'
    ");
    $checkPending->bind_param("ss", $username, $id_number);
    $checkPending->execute();
    $checkPending->store_result();

    if ($checkPending->num_rows > 0) {
        $checkPending->close();
        throw new Exception("There is already a pending request for this user.");
    }
    $checkPending->close();

    /* =========================
       PASSWORD HASH
    ========================== */
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    /* =========================
       PROFILE IMAGE SECURE UPLOAD
    ========================== */
    $profile_image_path = "images/profileIcon.jpg";

    if (!empty($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {

        if ($_FILES['profile_image']['size'] > 2 * 1024 * 1024) {
            throw new Exception("Image must not exceed 2MB.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($_FILES['profile_image']['tmp_name']);

        $allowed_mime = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!array_key_exists($mime, $allowed_mime)) {
            throw new Exception("Invalid image type.");
        }

        $ext = $allowed_mime[$mime];
        $new_name = bin2hex(random_bytes(16)) . "." . $ext;

        $upload_dir = __DIR__ . "/../images/";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $target_path = $upload_dir . $new_name;

        if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_path)) {
            throw new Exception("Failed to upload profile image.");
        }

        $profile_image_path = "images/" . $new_name;
    }

    /* =========================
       INSERT REQUEST
    ========================== */
    $creator_id = $_SESSION['user_id'] ?? null;
    if (!$creator_id) {
        throw new Exception("Unauthorized action.");
    }

    $stmt = $conn->prepare("
        INSERT INTO user_creation_requests
        (username, id_number, password_hash, role, profile_image, created_by)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "sssssi",
        $username,
        $id_number,
        $password_hash,
        $role,
        $profile_image_path,
        $creator_id
    );

    if (!$stmt->execute()) {
        throw new Exception("Failed to submit creation request.");
    }

    $request_id = $stmt->insert_id;
    $stmt->close();

    /* =========================
       HISTORY LOG (RESTORED & KEPT)
    ========================== */
    $creator_username = '';
    $creator_role = '';
    $creator_id_number = '';

    $cstmt = $conn->prepare("
        SELECT username, role, id_number 
        FROM user WHERE id = ?
    ");
    $cstmt->bind_param("i", $creator_id);
    $cstmt->execute();
    $cstmt->bind_result($creator_username, $creator_role, $creator_id_number);
    $cstmt->fetch();
    $cstmt->close();

    $historyDetails = [
        'performed_by' => [
            'id' => $creator_id,
            'username' => $creator_username,
            'role' => $creator_role,
            'id_number' => $creator_id_number
        ],
        'requested_user' => [
            'request_id' => $request_id,
            'username' => $username,
            'role' => $role,
            'id_number' => $id_number
        ],
        'status' => 'pending'
    ];

    $detailsJson = json_encode($historyDetails, JSON_UNESCAPED_UNICODE);

    $hstmt = $conn->prepare("
        INSERT INTO history_log
        (user_id, action, table_name, record_id, details)
        VALUES (?, 'User Creation Requested', 'user_creation_requests', ?, ?)
    ");

    $hstmt->bind_param("iis", $creator_id, $request_id, $detailsJson);
    $hstmt->execute();
    $hstmt->close();

    echo json_encode([
        "status"  => "success",
        "message" => "User creation request submitted. Awaiting approval."
    ]);

} catch (Exception $e) {

    http_response_code(400);

    echo json_encode([
        "status"  => "error",
        "message" => $e->getMessage()
    ]);
}
?>