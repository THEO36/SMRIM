<?php
require_once 'db_connect.php';
header('Content-Type: application/json');

try {
    session_start();

    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Unauthorized');
    }

    // Validate category
    $allowedCategories = ['uniform', 'book', 'misc'];
    $category = $_GET['category'] ?? '';

    if (!$category) {
        throw new Exception('Missing category');
    }

    if (!in_array($category, $allowedCategories)) {
        throw new Exception('Invalid category');
    }

    // Fetch sub-categories with allowed grades
    $sql = "
      SELECT sc.id, sc.name, sc.is_preset,
        COALESCE(GROUP_CONCAT(DISTINCT gl.code), '') AS allowed_grades
      FROM sub_categories sc
      LEFT JOIN sub_category_grade_levels scgl ON scgl.sub_category_id = sc.id
      LEFT JOIN grade_levels gl ON gl.id = scgl.grade_level_id
      WHERE sc.parent_category = ?
      GROUP BY sc.id
      ORDER BY sc.is_preset DESC, sc.name ASC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $category);
    $stmt->execute();
    $res = $stmt->get_result();

    $subCategories = [];
    while ($r = $res->fetch_assoc()) {
        $subCategories[] = [
            'id' => (int)$r['id'],
            'name' => $r['name'],
            'is_preset' => (int)$r['is_preset'],
            'allowed_grades' => $r['allowed_grades'] !== '' ? explode(',', $r['allowed_grades']) : []
        ];
    }

    echo json_encode([
        'status' => 'success',
        'data' => $subCategories
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'data' => []
    ]);
}
