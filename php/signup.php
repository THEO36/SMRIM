<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

header('Content-Type: application/json');
require_once 'db_connect.php';

try {

    /* =========================
       🔒 REQUIRE POST METHOD
    ========================== */
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Invalid request method.");
    }

    /* =========================
       🔒 REQUIRE LOGIN (Only Admin Can Create)
    ========================== */
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        throw new Exception("Unauthorized access.");
    }

    /* =========================
       INPUT SANITIZATION
    ========================== */
    $username  = trim($_POST['username'] ?? '');
    $role      = $_POST['role'] ?? '';
    $id_number = trim($_POST['id_number'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (!$username || !$role || !$id_number || !$password) {
        throw new Exception("All fields are required.");
    }

    if (!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $username)) {
        throw new Exception("Username must be 4–20 characters (letters, numbers, underscore only).");
    }

    if (!preg_match('/^[0-9]{4,15}$/', $id_number)) {
        throw new Exception("Invalid ID number format.");
    }

    /* =========================
       🔐 PASSWORD STRENGTH
    ========================== */
    if (
        strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password)
    ) {
        throw new Exception(
            "Password must be at least 8 characters long and include uppercase, lowercase, and a number."
        );
    }

    /* =========================
       🔒 ROLE VALIDATION
    ========================== */
    $allowed_roles = ['staff', 'admin'];
    if (!in_array($role, $allowed_roles, true)) {
        throw new Exception("Invalid role selected.");
    }

    /* =========================
       DUPLICATE CHECK
    ========================== */
    $check = $conn->prepare("SELECT id FROM user WHERE username = ? OR id_number = ?");
    $check->bind_param("ss", $username, $id_number);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $check->close();
        throw new Exception("Username or ID number already exists.");
    }
    $check->close();

    /* =========================
       PASSWORD HASH
    ========================== */
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    /* =========================
       SECURE IMAGE UPLOAD
    ========================== */
    $profile_image_path = "images/profileIcon.jpg";

    if (!empty($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {

        if ($_FILES['profile_image']['size'] > 2 * 1024 * 1024) {
            throw new Exception("Image must not exceed 2MB.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($_FILES['profile_image']['tmp_name']);

        $allowed_mimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!array_key_exists($mime, $allowed_mimes)) {
            throw new Exception("Invalid image type.");
        }

        $ext = $allowed_mimes[$mime];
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
       INSERT USER
    ========================== */
    $stmt = $conn->prepare("
        INSERT INTO user 
        (username, id_number, password_hash, role, profile_image, is_verified, must_change_password)
        VALUES (?, ?, ?, ?, ?, 0, 0)
    ");

    $stmt->bind_param("sssss", $username, $id_number, $password_hash, $role, $profile_image_path);

    if (!$stmt->execute()) {
        throw new Exception("Failed to insert user.");
    }

    $new_user_id = $stmt->insert_id;
    $stmt->close();

    /* =========================
       INSERT PERMISSIONS
    ========================== */
    $perm_stmt = $conn->prepare("
        INSERT INTO user_permissions (user_id, can_access_inventory)
        VALUES (?, 1)
    ");
    $perm_stmt->bind_param("i", $new_user_id);
    $perm_stmt->execute();
    $perm_stmt->close();

    /* =========================
       HISTORY LOG (KEPT)
    ========================== */
    $creator_id = $_SESSION['user_id'];

    $cstmt = $conn->prepare("SELECT username, role, id_number FROM user WHERE id = ?");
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
        'new_user' => [
            'id' => $new_user_id,
            'username' => $username,
            'role' => $role,
            'id_number' => $id_number,
            'can_access_inventory' => true
        ]
    ];

    $detailsJson = json_encode($historyDetails, JSON_UNESCAPED_UNICODE);

    $hstmt = $conn->prepare("
        INSERT INTO history_log (user_id, action, table_name, record_id, details)
        VALUES (?, 'User Created', 'user', ?, ?)
    ");
    $hstmt->bind_param("iis", $creator_id, $new_user_id, $detailsJson);
    $hstmt->execute();
    $hstmt->close();

    /* =========================
       SUCCESS RESPONSE
    ========================== */
    echo json_encode([
        "status"  => "success",
        "message" => "Account created successfully!"
    ]);

} catch (Exception $e) {

    http_response_code(400);

    echo json_encode([
        "status"  => "error",
        "message" => $e->getMessage()
    ]);
}
?>