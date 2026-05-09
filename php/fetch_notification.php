<?php
// Show PHP errors for debugging (turn off in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Response will always be JSON
header('Content-Type: application/json; charset=utf-8');

// Start session to access user_id and role
session_start();
require 'db_connect.php'; // Database connection file

$response = [
    'success' => false,
    'notifications' => [],
    'error' => null
];

// Get logged-in user info from session
$user_id = $_SESSION['user_id'] ?? null;
$user_role = $_SESSION['role'] ?? null;

// If user is not logged in, stop the script
if (!$user_id) {
    http_response_code(401); // Unauthorized
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

// Debug log (optional)
error_log("fetch_notifications.php executed for user_id=$user_id, role=$user_role");

// Prepare SQL query
// Fetch notifications that match:
// - the user's role
// - or have no role restriction (role IS NULL)
// - and are either for the specific user_id or general (user_id = 0 for broadcast)
$sql = "
    SELECT notification_id, user_id, message, is_read, created_at, role
    FROM notification
    WHERE 
        (role = ? OR role IS NULL)
        AND (user_id = ? OR user_id = 0)
    ORDER BY created_at DESC
";

// Use prepared statement for safety
$stmt = $conn->prepare($sql);
$stmt->bind_param('si', $user_role, $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Fetch all notifications into an array
$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

// Close connection
$stmt->close();
$conn->close();

// Respond with data
$response['success'] = true;
$response['notifications'] = $notifications;

echo json_encode($response);
?>
