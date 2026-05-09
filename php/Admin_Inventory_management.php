<?php
header('Content-Type: application/json');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once 'db_connect.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {

        // ==============================
        // FETCH GRADE LEVELS
        // ==============================
        case 'fetch_grades':
            $stmt = $conn->prepare("SELECT id, code, label FROM grade_levels ORDER BY id ASC");
            $stmt->execute();
            $gradeLevels = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            echo json_encode([
                'status' => 'success',
                'grade_levels' => $gradeLevels
            ]);
            break;

        // ==============================
        // FETCH SUB-CATEGORIES + ASSIGNED GRADES
        // ==============================
        case 'fetch_sub_categories':
            $category = $_GET['category'] ?? 'book';
            $allowed = ['uniform', 'book', 'misc'];
            if (!in_array($category, $allowed)) $category = 'book';

            // Fetch sub-categories
            $stmt = $conn->prepare("SELECT id, name, parent_category, is_preset FROM sub_categories WHERE parent_category = ? ORDER BY is_preset DESC, name ASC");
            $stmt->bind_param('s', $category);
            $stmt->execute();
            $subCategories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            // Fetch all assigned grades
            $stmt = $conn->prepare("SELECT sub_category_id, grade_level_id FROM sub_category_grade_levels");
            $stmt->execute();
            $assigned = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            echo json_encode([
                'status' => 'success',
                'sub_categories' => $subCategories,
                'assigned' => $assigned
            ]);
            break;

        // ==============================
        // ADD NEW SUB-CATEGORY
        // ==============================
        case 'add_sub_category':
            $name = trim($_POST['name'] ?? '');
            $parent = strtolower(trim($_POST['parent_category'] ?? 'misc'));
            $allowed = ['uniform', 'book', 'misc'];

            if (!$name) throw new Exception('Sub-category name required');
            if (!in_array($parent, $allowed)) throw new Exception('Invalid parent category');

            $stmt = $conn->prepare("INSERT INTO sub_categories (name, parent_category, is_preset) VALUES (?, ?, 0)");
            $stmt->bind_param('ss', $name, $parent);
            $stmt->execute();

            $id = $conn->insert_id;

            // Auto-assign all grade levels to new sub-category
            $gradeStmt = $conn->prepare("SELECT id FROM grade_levels");
            $gradeStmt->execute();
            $grades = $gradeStmt->get_result();

            $insertStmt = $conn->prepare("INSERT IGNORE INTO sub_category_grade_levels (sub_category_id, grade_level_id) VALUES (?, ?)");
            while ($row = $grades->fetch_assoc()) {
                $insertStmt->bind_param('ii', $id, $row['id']);
                $insertStmt->execute();
            }
            $gradeStmt->close();
            $insertStmt->close();

            echo json_encode(['status' => 'success', 'id' => $id]);
            break;

        // ==============================
        // EDIT SUB-CATEGORY NAME
        // ==============================
        case 'edit_sub_category':
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');

            if (!$id || !$name) throw new Exception('Missing parameters');

            $stmt = $conn->prepare("UPDATE sub_categories SET name = ? WHERE id = ?");
            $stmt->bind_param('si', $name, $id);
            $stmt->execute();

            echo json_encode(['status' => 'success']);
            break;

        // ==============================
        // DELETE SUB-CATEGORY
        // ==============================
        case 'delete_sub_category':
            $id = intval($_POST['id'] ?? 0);

            if (!$id) throw new Exception('Missing ID');

            // Delete assigned grades (cascade handles this but being explicit)
            $stmt = $conn->prepare("DELETE FROM sub_category_grade_levels WHERE sub_category_id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();

            // Delete sub-category
            $stmt = $conn->prepare("DELETE FROM sub_categories WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();

            echo json_encode(['status' => 'success']);
            break;

        // ==============================
        // UPDATE GRADE LEVELS FOR SUB-CATEGORY
        // ==============================
        case 'update_grades':
            $id = intval($_POST['sub_category_id'] ?? 0);
            $grades = array_map('intval', $_POST['grade_level_ids'] ?? []);

            if (!$id) throw new Exception('Missing sub-category ID');

            // Delete old assignments
            $stmt = $conn->prepare("DELETE FROM sub_category_grade_levels WHERE sub_category_id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();

            // Insert new assignments
            if (!empty($grades)) {
                $stmt = $conn->prepare("INSERT INTO sub_category_grade_levels (sub_category_id, grade_level_id) VALUES (?, ?)");
                foreach ($grades as $gradeId) {
                    $stmt->bind_param('ii', $id, $gradeId);
                    $stmt->execute();
                }
            }

            echo json_encode(['status' => 'success']);
            break;

        default:
            throw new Exception('Invalid action: ' . $action);
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}