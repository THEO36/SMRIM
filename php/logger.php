<?php
// logger.php
require_once 'db_connect.php';

/**
 * Logs an action to history_log and sends notifications.
 *
 * @param mysqli       $conn        Active DB connection
 * @param int|null     $user_id     User performing the action
 * @param string       $action      Action type (add, edit, delete, etc.)
 * @param string       $table       Target table
 * @param int|null     $record_id   ID of affected record
 * @param string|array $details     Message string or structured array
 * @param array        $notify_to   Array of user IDs to notify
 *
 * @throws Exception
 */
function logAction($conn, $user_id, $action, $table, $record_id = null, $details = null, array $notify_to = [])
{
    /* =============================
       🔹 FORMAT DETAILS FOR HISTORY
       ============================= */
    if (is_array($details)) {
        // If details contain changes, convert "Old → New" to "changed from Old to New"
        if (isset($details['changes']) && is_array($details['changes'])) {
            $formatted = [];
            foreach ($details['changes'] as $change) {
                if (preg_match('/(.+?):\s*(.*?)\s*→\s*(.*)/u', $change, $m)) {
                    $label = trim($m[1]);
                    $old   = trim($m[2]);
                    $new   = trim($m[3]);
                    $formatted[] = "$label changed from \"$old\" to \"$new\"";
                } else {
                    $formatted[] = $change; // keep as-is if pattern not found
                }
            }
            $details['changes'] = $formatted;
        }

        $jsonDetails = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } elseif ($details === null || $details === '') {
        $jsonDetails = null;
    } else {
        // Wrap plain string into an object for consistency
        $jsonDetails = json_encode(['message' => $details], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /* =============================
       🔹 INSERT INTO HISTORY LOG
       ============================= */
    $stmt = $conn->prepare("
        INSERT INTO history_log (user_id, action, table_name, record_id, details)
        VALUES (?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        throw new Exception("Failed to prepare history_log insert: " . $conn->error);
    }

    $stmt->bind_param("issis", $user_id, $action, $table, $record_id, $jsonDetails);
    if (!$stmt->execute()) {
        throw new Exception("Failed to insert history log: " . $stmt->error);
    }
    $stmt->close();

    /* =============================
       🔹 SEND NOTIFICATIONS
       ============================= */
    if (!empty($notify_to)) {
        // Prepare a human-friendly notification message
        if (is_array($details)) {
            if ($action === 'edit' && isset($details['changes'])) {
                $notifMessage = ($details['message'] ?? ucfirst($action) . " on $table")
                                . ". Changes: " . implode('; ', $details['changes']);
            } else {
                $notifMessage = $details['message'] ?? ucfirst($action) . " performed on $table";
            }
        } else {
            $notifMessage = is_string($details) ? $details : ucfirst($action) . " performed on $table";
        }

        $stmt2 = $conn->prepare("INSERT INTO notification (user_id, message) VALUES (?, ?)");
        if (!$stmt2) {
            throw new Exception("Failed to prepare notification insert: " . $conn->error);
        }

        foreach ($notify_to as $uid) {
            $stmt2->bind_param("is", $uid, $notifMessage);
            if (!$stmt2->execute()) {
                throw new Exception("Failed to insert notification for user $uid: " . $stmt2->error);
            }
        }

        $stmt2->close();
    }
}
