<?php

  /* =====================================================
       NO LONGER NEEDED THIS PHP
       ===================================================== */
require_once 'db_connect.php';
require_once 'inventory_helpers.php';
header('Content-Type: application/json');

try {
    session_start();
    $user_id = intval($_SESSION['user_id'] ?? 0);
    if (!$user_id) throw new Exception('Unauthorized');

    $name = trim($_POST['name'] ?? '');
    $parent = strtolower(trim($_POST['parent_category'] ?? ''));

    if (!$name) throw new Exception('Sub-category name is required.');
    $allowed = ['uniform','book','misc'];
    if (!in_array($parent, $allowed)) throw new Exception('Invalid parent category.');

    // Insert sub-category
    $id = insertSubCategory($conn, $name, $parent, $user_id);
    if (!$id) throw new Exception('Failed to create sub-category.');

    /* =====================================================
       AUTO-ASSIGN ALL GRADE LEVELS
       ===================================================== */
    // Fetch all grade levels from the database
    $gradeLevelsResult = $conn->query("SELECT id FROM grade_levels");
    if ($gradeLevelsResult) {
        while ($row = $gradeLevelsResult->fetch_assoc()) {
            $grade_id = (int)$row['id'];
            // Link sub-category to grade level
            $stmt = $conn->prepare("
                INSERT IGNORE INTO sub_category_grade_levels (sub_category_id, grade_level_id)
                VALUES (?, ?)
            ");
            $stmt->bind_param("ii", $id, $grade_id);
            $stmt->execute();
            $stmt->close();
        }
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Sub-category created or exists. All grade levels auto-assigned.',
        'id' => (int)$id,
        'name' => $name
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
