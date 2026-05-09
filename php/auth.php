<?php
// auth.php
// Must be included at the top of any page that requires authentication

if (!isset($_SESSION)) {
    session_start();
}

require_once 'db_connect.php';

// If user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

// Fetch user info, blocked status, and permissions
$stmt = $conn->prepare("
    SELECT u.role, 
           COALESCE(p.can_access_inventory, 0) AS can_access_inventory
    FROM user u
    LEFT JOIN user_permissions p ON u.id = p.user_id
    WHERE u.id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stmt->bind_result($role, $can_access_inventory);

if ($stmt->fetch()) {
    // Save session variables
    $_SESSION['role'] = $role;
    $_SESSION['can_access_inventory'] = intval($can_access_inventory);
} else {
    // User not found
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit;
}

$stmt->close();

// Optional: Check if allowed roles are defined for this page
if (isset($allowed_roles) && is_array($allowed_roles)) {
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        // Redirect to previous page or dashboard
        $referrer = $_SERVER['HTTP_REFERER'] ?? 'dashboard.php';
        header("Location: " . $referrer);
        exit;
    }
}
?>
