<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log("fetch_history_log.php fatal: " . json_encode($err));
        if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        echo json_encode(['success' => false, 'logs' => [], 'error' => 'Server error occurred. Check server logs.']);
    }
});

session_start();
require 'db_connect.php';

$response = ['success' => false, 'logs' => [], 'error' => null];

$user_id   = $_SESSION['user_id'] ?? null;
$user_role = $_SESSION['role']    ?? null;

if (!$user_id) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

// Debug log to confirm execution
error_log("fetch_history_log.php executed for user_id=$user_id, role=$user_role");

// Fetch all category names for replacement
$categoryNames = [];
$result = $conn->query("SELECT id, name FROM inventory_categories");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categoryNames[$row['id']] = $row['name'];
    }
    $result->close();
}

/**
 * Recursively replace category_id with category name in the data array
 */
function replaceCategoryIdWithName($data, $categoryNames) {
    if (is_array($data)) {
        foreach ($data as $key => &$value) {
            if ($key === 'category_id' && isset($categoryNames[$value])) {
                $value = $categoryNames[$value];  // Replace ID with name
            } elseif (is_array($value)) {
                $value = replaceCategoryIdWithName($value, $categoryNames);
            }
        }
    }
    return $data;
}

// --- Incoming filters ---
$search       = trim($_GET['search'] ?? '');
$actionFilter = trim($_GET['action'] ?? '');
$tableFilter  = trim($_GET['table'] ?? '');

// --- Allowlists ---
$allowedTables = [
    'inventory','inventory_variants','user','users','request',
    'password_reset_requests','inventory_group'
];
$allowedActions = [
    'add','edit','delete',
    'User Login','User Created','Password Reset Requested',
    'Password Request','Password Reset',
    'Inventory Permission','Deleted User'
];

// --- Sanitize filters ---
if ($actionFilter !== '' && !in_array($actionFilter, $allowedActions, true)) {
    $actionFilter = '';
}
if ($tableFilter !== '' && !in_array($tableFilter, $allowedTables, true)) {
    $tableFilter = '';
}

// --- Detect whether 'user' or 'users' table exists ---
$usersTable = null;
foreach (['users','user'] as $candidate) {
    $safe = $conn->real_escape_string($candidate);
    $chk = $conn->query("SHOW TABLES LIKE '{$safe}'");
    if ($chk && $chk->num_rows > 0) { $usersTable = $candidate; break; }
}

// --- Build SELECT and JOIN ---
$select = "h.id, h.user_id, h.action, h.table_name, h.record_id, h.details, h.created_at";
$join = "";
if ($usersTable) {
    // use username since your table doesn't have full_name
    $select .= ", u.username AS full_name";
    $join = " LEFT JOIN `{$usersTable}` u ON u.id = h.user_id ";
} else {
    $select .= ", NULL AS full_name";
}

$query = "SELECT {$select} FROM history_log h {$join} WHERE 1=1";
$params = [];
$types  = "";

// --- Role restriction ---
if ($user_role !== 'admin') {
    $query .= " AND h.table_name = 'request'";
}

// --- Apply search ---
if ($search !== '') {
    $query .= " AND (h.details LIKE ? OR h.action LIKE ? OR h.table_name LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= "sss";
}

// --- Apply action filter ---
if ($actionFilter !== '') {
    $query .= " AND h.action = ?";
    $params[] = $actionFilter; $types .= "s";
}

// --- Apply table filter ---
if ($tableFilter !== '') {
    if ($tableFilter === 'inventory_group') {
        $query .= " AND (h.table_name = 'inventory' OR h.table_name = 'inventory_variants')";
    } else {
        $query .= " AND h.table_name = ?";
        $params[] = $tableFilter; $types .= "s";
    }
}

// --- Final ordering and limit ---
$query .= " ORDER BY h.created_at DESC LIMIT 100";

// --- Prepare statement ---
$stmt = $conn->prepare($query);
if (!$stmt) {
    http_response_code(500);
    $response['error'] = "Prepare failed: " . $conn->error;
    error_log("fetch_history_log.php prepare failed: " . $conn->error);
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    $conn->close();
    exit;
}

// --- Bind parameters if any ---
if (!empty($params)) {
    // bind_param requires parameters passed by reference; build array of references
    $bind_names = [];
    $bind_names[] = $types;
    foreach ($params as $k => $v) {
        $bind_names[] = &$params[$k];
    }
    $bound = call_user_func_array([$stmt, 'bind_param'], $bind_names);
    if ($bound === false) {
        http_response_code(500);
        $response['error'] = "bind_param failed: " . $stmt->error;
        error_log("fetch_history_log.php bind_param failed: " . $stmt->error);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        $stmt->close();
        $conn->close();
        exit;
    }
} 

// --- Execute query ---
if (!$stmt->execute()) {
    http_response_code(500);
    $response['error'] = "Execute failed: " . $stmt->error;
    error_log("fetch_history_log.php execute failed: " . $stmt->error);
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    $stmt->close();
    $conn->close();
    exit;
} 

// --- Fetch results ---
$result = $stmt->get_result();
$logs = [];
while ($row = $result->fetch_assoc()) {
    $details = $row['details'];
    $parsed = json_decode($details, true);
    $row['details_json'] = (json_last_error() === JSON_ERROR_NONE) ? $parsed : null;
    
    // Replace category_id with name in the parsed data
    if ($row['details_json']) {
        $row['details_json'] = replaceCategoryIdWithName($row['details_json'], $categoryNames);
        $row['details_raw'] = json_encode($row['details_json'], JSON_UNESCAPED_UNICODE);
    } else {
        $row['details_raw'] = $details;
    }
    
    $logs[] = $row;
}

$stmt->close();
$conn->close();

$response['success'] = true;
$response['logs'] = $logs;
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
?>
