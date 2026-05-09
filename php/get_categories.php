<?php
require_once 'db_connect.php';

header('Content-Type: application/json; charset=utf-8');

$response = [
    'status' => 'error',
    'message' => 'Something went wrong.',
    'data' => []
];

try {

    $stmt = $conn->prepare("
        SELECT id, name, created_at
        FROM inventory_categories
        ORDER BY FIELD(id, 3, 4, 1, 2, 5)
    ");

    if (!$stmt) {
        throw new Exception($conn->error);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $categories = [];

    while ($row = $result->fetch_assoc()) {
        $categories[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'created_at' => $row['created_at']
        ];
    }

    $stmt->close();

    $response['status'] = 'success';
    $response['message'] = 'Categories fetched successfully.';
    $response['data'] = $categories;

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);