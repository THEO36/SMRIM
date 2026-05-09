<?php
header('Content-Type: application/json');
require_once "db_connect.php"; // $conn = new mysqli(...)

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Invalid request method.");
    }

    $data = json_decode(file_get_contents("php://input"), true);
    $user_id = $data['user_id'] ?? '';          // the target whose password is being reset
    $new_password = $data['new_password'] ?? '';
    $performed_by = $data['performed_by'] ?? ''; // the admin (or actor) performing the reset

    if (!$user_id || !$new_password || !$performed_by) {
        throw new Exception("Missing user ID, password, or performer ID.");
    }

    // 🧭 1️⃣ Get target user info
    $check_user = $conn->prepare("SELECT id, username, role FROM user WHERE id = ?");
    $check_user->bind_param("i", $user_id);
    $check_user->execute();
    $user = $check_user->get_result()->fetch_assoc();
    $check_user->close();

    if (!$user) {
        throw new Exception("Target user not found.");
    }

    // 👤 1️⃣b Get performer info
    $check_actor = $conn->prepare("SELECT id, username, role FROM user WHERE id = ?");
    $check_actor->bind_param("i", $performed_by);
    $check_actor->execute();
    $actor = $check_actor->get_result()->fetch_assoc();
    $check_actor->close();

    if (!$actor) {
        throw new Exception("Performer not found.");
    }

    // 🕒 2️⃣ Check if target recently reset their password
    $check_recent = $conn->prepare("
        SELECT created_at 
        FROM history_log
        WHERE user_id = ? 
          AND action = 'Password Reset'
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $check_recent->bind_param("i", $user_id);
    $check_recent->execute();
    $recent = $check_recent->get_result()->fetch_assoc();
    $check_recent->close();

    if ($recent) {
        $lastReset = strtotime($recent['created_at']);
        $now = time();
        $minutesSinceLast = ($now - $lastReset) / 60;
        if ($minutesSinceLast < 5) {
            $wait = ceil(5 - $minutesSinceLast);
            throw new Exception("You can only reset this user’s password once every 5 minutes. Please wait {$wait} more minute(s).");
        }
    }

    // 🔒 3️⃣ Update target user’s password
    $hash = password_hash($new_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE user SET password_hash = ?, must_change_password = 0 WHERE id = ?");
    if (!$stmt) throw new Exception("DB error: " . $conn->error);
    $stmt->bind_param("si", $hash, $user_id);

    if (!$stmt->execute()) {
        throw new Exception("Failed to update password: " . $stmt->error);
    }
    $stmt->close();

    // 🧑‍💼 4️⃣ Notify all admins
    $admin_result = $conn->query("SELECT id FROM user WHERE role = 'admin'");
    if ($admin_result) {
        $admin_message = "{$actor['role']} {$actor['username']} reset the password of {$user['role']} {$user['username']} (User ID {$user['id']}).";
        while ($admin = $admin_result->fetch_assoc()) {
            $admin_id = $admin['id'];
            $notif_admin_stmt = $conn->prepare(
                "INSERT INTO notification (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())"
            );
            if ($notif_admin_stmt) {
                $notif_admin_stmt->bind_param("is", $admin_id, $admin_message);
                $notif_admin_stmt->execute();
                $notif_admin_stmt->close();
            }
        }
    }

    // 🧾 5️⃣ Log the action
    $details = json_encode([
        'performed_by' => [
            'id' => $actor['id'],
            'username' => $actor['username'],
            'role' => $actor['role']
        ],
        'target_user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role']
        ],
        'reset_time' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);

    $hstmt = $conn->prepare("
        INSERT INTO history_log (user_id, action, table_name, record_id, details, created_at)
        VALUES (?, 'Password Reset', 'user', ?, ?, NOW())
    ");
    $hstmt->bind_param("iis", $performed_by, $user_id, $details);
    $hstmt->execute();
    $hstmt->close();

    echo json_encode([
        "status" => "success",
        "message" => "Password updated successfully. Admins have been notified."
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>
