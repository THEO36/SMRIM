<?php
header('Content-Type: application/json');
require_once "db_connect.php";

$sql = "
SELECT 
    u.id,
    u.username,
    u.id_number,
    u.role,
    u.profile_image,
    COALESCE(p.can_access_inventory,0) AS can_access_inventory,
    pr.request_id AS latest_request_id,
    pr.status AS latest_request_status,
    pr.created_at AS latest_request_at
FROM user u
LEFT JOIN user_permissions p 
       ON u.id = p.user_id
LEFT JOIN (
    SELECT r.target_user_id, r.request_id, r.status, r.created_at
    FROM password_reset_requests r
    INNER JOIN (
        SELECT target_user_id, MAX(created_at) AS max_created
        FROM password_reset_requests
        WHERE status = 'pending'
        GROUP BY target_user_id
    ) t ON r.target_user_id = t.target_user_id 
       AND r.created_at = t.max_created
    WHERE r.status = 'pending'
) pr ON u.id = pr.target_user_id

-- Exclude super_admin from regular listing
WHERE u.role != 'super_admin'

-- Proper role order
ORDER BY FIELD(u.role,'admin','staff'), u.username
";

$res = $conn->query($sql);

$users = [];

while ($row = $res->fetch_assoc()) {
    $row['can_access_inventory'] = (int)$row['can_access_inventory'];
    $row['latest_request_id'] = $row['latest_request_id'] !== null ? (int)$row['latest_request_id'] : null;
    $row['latest_request_status'] = $row['latest_request_status'] ?? null;
    $users[] = $row;
}

echo json_encode($users);