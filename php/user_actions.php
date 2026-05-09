<?php
header('Content-Type: application/json');
require_once "db_connect.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
error_reporting(E_ALL & ~E_NOTICE);

try {
    // Support both JSON (fetch) and multipart form-data (file uploads from forms)
    $data = null;
    $isForm = false;
    if (!empty($_POST['action'])) {
        $isForm = true;
        $data = $_POST;
    } else {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) throw new Exception('Invalid JSON payload');
    }

    $action     = $data['action'] ?? '';
    $user_id    = intval($data['user_id'] ?? 0);
    $value      = $data['value'] ?? null;
    $request_id = intval($data['request_id'] ?? 0);
    $admin_id   = intval($data['admin_id'] ?? 0);

    if ($user_id <= 0 && !in_array($action, ['approve_request','reject_request'], true))
        throw new Exception('Valid user_id required');

    // Fetch target user info
    $targetUser = null;
    if ($user_id > 0) {
        $stmt = $conn->prepare("SELECT id, username, role, id_number FROM user WHERE id=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $targetUser = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$targetUser) throw new Exception('Target user not found');
    }

    // Fetch admin info
    $adminUser = null;
    if ($admin_id > 0) {
        $stmt = $conn->prepare("SELECT id, username, role FROM user WHERE id=?");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $adminUser = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }

    switch ($action) {

        /* ==============================
         * 1) SET INVENTORY PERMISSION
         * ============================== */
        case 'set_permission':
            $value = intval($value);
            if (!in_array($value, [0,1], true)) throw new Exception('Invalid permission value');

            // Update or insert permission
            $stmt = $conn->prepare("UPDATE user_permissions SET can_access_inventory=? WHERE user_id=?");
            $stmt->bind_param("ii", $value, $user_id);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                $ins = $conn->prepare("INSERT INTO user_permissions (user_id, can_access_inventory) VALUES (?,?)");
                $ins->bind_param("ii", $user_id, $value);
                $ins->execute();
            }

            // Notify user
            $notifMsg = $value
                ? "You now have inventory access."
                : "You no longer have inventory access.";
            $notifMsg .= " (Admin: {$adminUser['username']})";

            $notif = $conn->prepare("INSERT INTO notification (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
            $notif->bind_param("is", $user_id, $notifMsg);
            $notif->execute();

            // Log history with username & id_number
            $details = json_encode([
                'target_user_id'=>$targetUser['id'],
                'username'=>$targetUser['username'],
                'id_number'=>$targetUser['id_number'],
                'target_user_role'=>$targetUser['role'],
                'granted'=>$value
            ]);
            $stmt = $conn->prepare("INSERT INTO history_log (user_id, action, table_name, record_id, details) VALUES (?,?,?,?,?)");
            $actionName = 'Inventory Permission';
            $tableName = 'user_permissions';
            $stmt->bind_param("issis", $admin_id, $actionName, $tableName, $user_id, $details);
            $stmt->execute();

            echo json_encode(['status'=>'success','message'=>'Inventory permission updated','value'=>$value]);
            exit;

        /* ==============================
         * 2) DELETE USER
         * ============================== */
        case 'delete_user':
            // Prevent deletion if this is the last admin
            if ($targetUser['role'] === 'admin') {
                $countStmt = $conn->prepare("SELECT COUNT(*) as count FROM user WHERE role='admin'");
                $countStmt->execute();
                $countResult = $countStmt->get_result();
                $count = $countResult->fetch_assoc()['count'];
                if ($count <= 1) {
                    throw new Exception('Cannot delete the last admin user.');
                }
            }

            $stmt = $conn->prepare("DELETE FROM user WHERE id=?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $details = json_encode([
                    'deleted_user_id'=>$targetUser['id'],
                    'username'=>$targetUser['username'],
                    'id_number'=>$targetUser['id_number'],
                    'deleted_user_role'=>$targetUser['role']
                ]);
                $stmt = $conn->prepare("INSERT INTO history_log (user_id, action, table_name, record_id, details) VALUES (?,?,?,?,?)");
                $actionName = 'Deleted User';
                $tableName = 'user';
                $stmt->bind_param("issis", $admin_id, $actionName, $tableName, $user_id, $details);
                $stmt->execute();

                echo json_encode(['status'=>'success','message'=>'User deleted']);
            } else {
                echo json_encode(['status'=>'error','message'=>'User not found or delete failed']);
            }
            exit;

        /* ==============================
         * 4) RESET PASSWORD
         * ============================== */
        case 'reset_password':
            $newPass = trim($value);
            if (strlen($newPass) < 4) throw new Exception('Password must be at least 4 characters');

            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE user SET password_hash=? WHERE id=?");
            $stmt->bind_param("si", $hashed, $user_id);
            $stmt->execute();

            // Delete pending requests
            $del = $conn->prepare("DELETE FROM password_reset_requests WHERE target_user_id=?");
            $del->bind_param("i", $user_id);
            $del->execute();

            // Log history (no password)
            $details = json_encode([
                'target_user_id'=>$targetUser['id'],
                'username'=>$targetUser['username'],
                'id_number'=>$targetUser['id_number'],
                'target_user_role'=>$targetUser['role'],
                'note'=>'Password changed by admin'
            ]);
            $stmt = $conn->prepare("INSERT INTO history_log (user_id, action, table_name, record_id, details) VALUES (?,?,?,?,?)");
            $actionName = 'Password Request';
            $tableName = 'user';
            $stmt->bind_param("issis", $admin_id, $actionName, $tableName, $user_id, $details);
            $stmt->execute();

            echo json_encode(['status'=>'success','message'=>'Password reset and requests removed']);
            exit;

        /* ==============================
         * 5 & 6) APPROVE / REJECT REQUEST
         * ============================== */
        case 'approve_request':
        case 'reject_request':
            if ($request_id <= 0) throw new Exception('Request ID required');
            $status = $action === 'approve_request' ? 'approved' : 'rejected';

            $stmt = $conn->prepare("UPDATE password_reset_requests SET status=?, approver_id=?, resolved_at=NOW() WHERE request_id=? AND status='pending'");
            $stmt->bind_param("sii", $status, $admin_id, $request_id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                if ($action === 'reject_request') {
                    $del = $conn->prepare("DELETE FROM password_reset_requests WHERE request_id=?");
                    $del->bind_param("i", $request_id);
                    $del->execute();
                }

                $details = json_encode([
                    'request_id'=>$request_id,
                    'status'=>$status
                ]);
                $stmt = $conn->prepare("INSERT INTO history_log (user_id, action, table_name, record_id, details) VALUES (?,?,?,?,?)");
                $actionName = 'Password Request';
                $tableName = 'password_reset_requests';
                $stmt->bind_param("issis", $admin_id, $actionName, $tableName, $request_id, $details);
                $stmt->execute();

                echo json_encode(['status'=>'success','message'=>"Request {$status}"]);
            } else {
                echo json_encode(['status'=>'error','message'=>'Request not found or already processed']);
            }
            exit;

        /* ==============================
         * 7) EDIT USER
         * ============================== */
        case 'edit_user':
            $username = $data['username'] ?? '';
            $id_number = $data['id_number'] ?? '';
            $role = $data['role'] ?? '';

           if ($username === '' || $id_number === '') {
            throw new Exception('Username and ID Number are required');
                }

                if (!ctype_digit($id_number) || strlen($id_number) < 6 || strlen($id_number) > 10) {
                    throw new Exception("ID Number must be 6-10 digits");
                }

            // Check if username already exists (for a different user)
            $checkStmt = $conn->prepare("SELECT id FROM user WHERE username=? AND id != ?");
            $checkStmt->bind_param("si", $username, $user_id);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                throw new Exception('Username already exists');
            }
            $checkStmt->close();

            // Check if id_number already exists (for a different user)
            $checkStmt2 = $conn->prepare("SELECT id FROM user WHERE id_number=? AND id != ?");
            $checkStmt2->bind_param("si", $id_number, $user_id);
            $checkStmt2->execute();
            if ($checkStmt2->get_result()->num_rows > 0) {
                throw new Exception('ID Number already exists');
            }
            $checkStmt2->close();

            // Update user
            $stmt = $conn->prepare("UPDATE user SET username=?, id_number=?, role=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $id_number, $role, $user_id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                // Log history
                $details = json_encode([
                    'target_user_id'=>$targetUser['id'],
                    'previous_username'=>$targetUser['username'],
                    'previous_id_number'=>$targetUser['id_number'],
                    'previous_role'=>$targetUser['role'],
                    'new_username'=>$username,
                    'new_id_number'=>$id_number,
                    'new_role'=>$role
                ]);
                $logStmt = $conn->prepare("INSERT INTO history_log (user_id, action, table_name, record_id, details) VALUES (?,?,?,?,?)");
                $actionName = 'Edit User';
                $tableName = 'user';
                $logStmt->bind_param("issis", $admin_id, $actionName, $tableName, $user_id, $details);
                $logStmt->execute();

                echo json_encode(['status'=>'success','message'=>'User updated successfully']);
            } else {
                echo json_encode(['status'=>'error','message'=>'No changes made or user not found']);
            }
            exit;

        /* ==============================
         * 9) UPDATE USER (multipart form-data with optional image)
         * Used by front-end edit modal (form upload)
         * ============================== */
        case 'update_user':
            // Only accept via form-data or POST
            if (!$isForm) throw new Exception('update_user expects form-data POST');

            $user_id = intval($_POST['user_id'] ?? 0);
            $username = trim($_POST['username'] ?? '');
            $id_number = trim($_POST['id_number'] ?? '');
            $admin_id = intval($_POST['admin_id'] ?? 0);

            if ($user_id <= 0) throw new Exception('Valid user_id required');
            if ($username === '' || $id_number === '') throw new Exception('Username and ID Number are required');

            // Check username duplicate
            $checkStmt = $conn->prepare("SELECT id FROM user WHERE username=? AND id != ?");
            $checkStmt->bind_param("si", $username, $user_id);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                throw new Exception('Username already exists');
            }
            $checkStmt->close();

            // Check id_number duplicate
            $checkStmt2 = $conn->prepare("SELECT id FROM user WHERE id_number=? AND id != ?");
            $checkStmt2->bind_param("si", $id_number, $user_id);
            $checkStmt2->execute();
            if ($checkStmt2->get_result()->num_rows > 0) {
                throw new Exception('ID Number already exists');
            }
            $checkStmt2->close();

            $profilePath = null;
            if (!empty($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $u = $_FILES['profile_image'];
                $ext = pathinfo($u['name'], PATHINFO_EXTENSION);
                $safeExt = preg_replace('/[^a-zA-Z0-9]/', '', $ext);
                $filename = 'profile_' . time() . '_' . bin2hex(random_bytes(6)) . ($safeExt ? '.' . $safeExt : '');
                $targetDir = __DIR__ . '/../uploads/';
                if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
                $target = $targetDir . $filename;
                if (!move_uploaded_file($u['tmp_name'], $target)) {
                    throw new Exception('Failed to move uploaded file');
                }
                // store relative path
                $profilePath = 'uploads/' . $filename;
            }

            // Build update query
            if ($profilePath !== null) {
                $stmt = $conn->prepare("UPDATE user SET username=?, id_number=?, profile_image=? WHERE id=?");
                $stmt->bind_param("sssi", $username, $id_number, $profilePath, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE user SET username=?, id_number=? WHERE id=?");
                $stmt->bind_param("ssi", $username, $id_number, $user_id);
            }
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                // Fetch previous target user info for logging - best-effort
                $stmtPrev = $conn->prepare("SELECT id, username, id_number, profile_image FROM user WHERE id=?");
                $stmtPrev->bind_param("i", $user_id);
                $stmtPrev->execute();
                $newUser = $stmtPrev->get_result()->fetch_assoc();
                $stmtPrev->close();

                $details = json_encode([
                    'target_user_id'=>$user_id,
                    'new_username'=>$newUser['username'],
                    'new_id_number'=>$newUser['id_number'],
                    'new_profile_image'=>$newUser['profile_image'] ?? null
                ]);
                $logStmt = $conn->prepare("INSERT INTO history_log (user_id, action, table_name, record_id, details) VALUES (?,?,?,?,?)");
                $actionName = 'Update User';
                $tableName = 'user';
                $logStmt->bind_param("issis", $admin_id, $actionName, $tableName, $user_id, $details);
                $logStmt->execute();

                echo json_encode(['status'=>'success','message'=>'User updated successfully']);
            } else {
                echo json_encode(['status'=>'error','message'=>'No changes made or update failed']);
            }
            exit;

        /* ==============================
         * 8) CHANGE PASSWORD
         * ============================== */
        case 'change_password':
            $newPass = trim($data['password'] ?? '');
            if (strlen($newPass) < 4) throw new Exception('Password must be at least 4 characters');

            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE user SET password_hash=? WHERE id=?");
            $stmt->bind_param("si", $hashed, $user_id);
            $stmt->execute();

            // Log history (no password shown)
            $details = json_encode([
                'target_user_id'=>$targetUser['id'],
                'username'=>$targetUser['username'],
                'id_number'=>$targetUser['id_number'],
                'target_user_role'=>$targetUser['role'],
                'note'=>'Password changed by admin via Dean portal'
            ]);
            $logStmt = $conn->prepare("INSERT INTO history_log (user_id, action, table_name, record_id, details) VALUES (?,?,?,?,?)");
            $actionName = 'Password Changed';
            $tableName = 'user';
            $logStmt->bind_param("issis", $admin_id, $actionName, $tableName, $user_id, $details);
            $logStmt->execute();

            echo json_encode(['status'=>'success','message'=>'Password changed successfully']);
            exit;

        default:
            throw new Exception('Invalid action');
    }

} catch (Throwable $e) {
    echo json_encode(['status'=>'error','message'=>'Server error: '.$e->getMessage()]);
}
?>
