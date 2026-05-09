<?php
header('Content-Type: application/json');
require 'db_connect.php';

/* =====================================================
   FETCH REQUESTER INFO (request) by request_id & info=1
   URL: get_requests.php?request_id=5&info=1
===================================================== */
if (isset($_GET['request_id']) && isset($_GET['info'])) {

    $request_id = (int)$_GET['request_id'];

    $sql = "SELECT * FROM request WHERE id = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Query prepare failed',
            'details' => $conn->error
        ]);
        exit;
    }

    $stmt->bind_param('i', $request_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    // Decode JSON request_data
    if ($result && !empty($result['request_data'])) {
        $result['request_data'] = json_decode($result['request_data'], true);
    }

    echo json_encode(['request' => $result ?: null]);

    $stmt->close();
    $conn->close();
    exit;
}

/* =====================================================
   FETCH REQUEST ITEMS (by request_id only)
   URL: get_requests.php?request_id=5
===================================================== */
if (isset($_GET['request_id'])) {

    $request_id = (int)$_GET['request_id'];

    $sql = "
        SELECT 
            id,
            request_id,
            inventory_id,
            variant_id,
            item_name,
            variant_name,
            qty,
            price,
            type,
            gender,
            image,
            variant_image
        FROM request_items
        WHERE request_id = ?
        ORDER BY id ASC
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Query prepare failed',
            'details' => $conn->error
        ]);
        exit;
    }

    $stmt->bind_param('i', $request_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $items = [];
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }

    echo json_encode([
        'request_id' => $request_id,
        'items'      => $items
    ]);

    $stmt->close();
    $conn->close();
    exit;
}

/* =====================================================
   PAGINATION / SEARCH / FILTER (list of requests)
===================================================== */
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit  = 10;
$offset = ($page - 1) * $limit;

$filter = $_GET['filter'] ?? 'receipt_number';
$search = trim($_GET['search'] ?? '');

$allowedFilters = ['id','receipt_number','full_name','school_id','requester_type','date_requested'];
if (!in_array($filter, $allowedFilters)) $filter = 'receipt_number';

$where = [];
$params = [];
$types = '';

if ($search !== '') {
    if ($filter === 'id') {
        $where[] = "id = ?";
        $params[] = (int)$search;
        $types .= 'i';
    } elseif ($filter === 'date_requested') {
        $where[] = "DATE(date_requested) LIKE ?";
        $params[] = "%$search%";
        $types .= 's';
    } else {
        $where[] = "$filter LIKE ?";
        $params[] = "%$search%";
        $types .= 's';
    }
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT SQL_CALC_FOUND_ROWS *
    FROM request
    $whereSql
    ORDER BY date_requested DESC
    LIMIT ? OFFSET ?
";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Query prepare failed',
        'details' => $conn->error
    ]);
    exit;
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$requests = [];
while ($row = $res->fetch_assoc()) {
    if (!empty($row['request_data'])) {
        $row['request_data'] = json_decode($row['request_data'], true);
    }
    $requests[] = $row;
}

$totalRes = $conn->query("SELECT FOUND_ROWS() AS total");
$total = (int)($totalRes->fetch_assoc()['total'] ?? 0);

echo json_encode([
    'requests' => $requests,
    'total'    => $total,
    'limit'    => $limit,
    'page'     => $page
]);

$stmt->close();
$conn->close();
?>
