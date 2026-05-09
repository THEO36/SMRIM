<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(E_ALL);

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

register_shutdown_function(function() {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (ob_get_length()) ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Fatal error: ' . $err['message']
        ]);
        exit;
    }
});

require_once 'db_connect.php';
require_once 'inventory_helpers.php';

header('Content-Type: application/json');

try {

    session_start();

    if (empty($_SESSION['user_id'])) {
        throw new Exception("User not logged in.");
    }

    $user_id = (int)$_SESSION['user_id'];

    /* =========================
       FETCH USER INFO
    ========================= */

    $stmt = $conn->prepare("SELECT username, role, id_number FROM user WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($username, $role, $id_number);

    if (!$stmt->fetch()) {
        throw new Exception("Invalid user session.");
    }
    $stmt->close();

    $conn->begin_transaction();

    /* =========================
       INPUTS
    ========================= */

    $item         = trim($_POST['item'] ?? '');
    $category_id  = (int)($_POST['category_id'] ?? 0);
    $inventory_id = (int)($_POST['inventory_id'] ?? 0);

    $grade_ids = [];

    if (!$inventory_id && (!$item || !$category_id)) {
        throw new Exception("Item and Category are required.");
    }

    /* =========================
       VALIDATE CATEGORY
    ========================= */

    if (!$inventory_id) {
        $stmt = $conn->prepare("SELECT id FROM inventory_categories WHERE id = ?");
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            throw new Exception("Invalid category.");
        }

        $stmt->close();
    }

    /* =========================
       HANDLE IMAGE
    ========================= */

    $imagePath = '';

    if (!$inventory_id && !empty($_FILES['image']['name'])) {
        $imagePath = uploadInventoryImage($_FILES['image']);
    }

    /* =====================================================
       INSERT INVENTORY (ONLY IF NEW)
    ===================================================== */

    if (!$inventory_id) {

        /* =========================
           PREVENT DUPLICATE ITEM
        ========================= */

        $stmt = $conn->prepare("
            SELECT id 
            FROM inventory 
            WHERE LOWER(item) = LOWER(?) 
            AND category_id = ?
            LIMIT 1
        ");

        $stmt->bind_param("si", $item, $category_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->close();
            throw new Exception("This item already exists in the selected category.");
        }

        $stmt->close();

        /* =========================
       FETCH CATEGORY NAME FROM DB
    ========================= */

    $stmt = $conn->prepare("SELECT name FROM inventory_categories WHERE id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $stmt->bind_result($categoryName);
    
    if (!$stmt->fetch()) {
        throw new Exception("Category not found.");
    }
    $stmt->close();

    /* =========================
       INSERT INVENTORY
    ========================= */

    $stmt = $conn->prepare("
        INSERT INTO inventory (category_id, category, item, image, date_added)
        VALUES (?, ?, ?, ?, CURDATE())
    ");

    $stmt->bind_param("isss", $category_id, $categoryName, $item, $imagePath);
    $stmt->execute();

    $inventory_id = $stmt->insert_id;
    $stmt->close();

        /* =========================
           ATTACH GRADE LEVELS
        ========================= */

        $grade_ids = [];

        if (!empty($_POST['grade_levels']) && is_array($_POST['grade_levels'])) {

            foreach ($_POST['grade_levels'] as $code) {

                $stmt = $conn->prepare("SELECT id FROM grade_levels WHERE code = ?");
                $stmt->bind_param("s", $code);
                $stmt->execute();
                $stmt->bind_result($gid);

                if ($stmt->fetch()) {
                    $grade_ids[] = $gid;
                }

                $stmt->close();
            }
        }

        attachGradeLevels($conn, $inventory_id, array_unique($grade_ids));
    }

    $grade_labels = getGradeLabelsByIds($conn, array_unique($grade_ids));

    /* =========================
       HANDLE VARIANTS
    ========================= */

    $variants = json_decode($_POST['variants'] ?? '[]', true);

    if (!is_array($variants) || empty($variants)) {
        $variants = [[
            'subject' => 'Default',
            'qty'     => 0,
            'price'   => 0,
            'gender'  => 'Unisex',
            'title'   => ''
        ]];
    }

    // Process uploaded images into an array
  $uploadedImages = [];

if (isset($_FILES['variant_images']) && isset($_FILES['variant_images']['name'])) {

    foreach ($_FILES['variant_images']['name'] as $idx => $name) {

        if (!empty($name) && $_FILES['variant_images']['error'][$idx] === 0) {

            $uploadedImages[] = [
                'name'     => $_FILES['variant_images']['name'][$idx],
                'type'     => $_FILES['variant_images']['type'][$idx],
                'tmp_name' => $_FILES['variant_images']['tmp_name'][$idx],
                'error'    => $_FILES['variant_images']['error'][$idx],
                'size'     => $_FILES['variant_images']['size'][$idx]
            ];
        }
    }
}

$imageIndex = 0;

    foreach ($variants as $index => $v) {

        $variantImage = $imagePath;

        // Use next available uploaded image (if any remain)
        if ($imageIndex < count($uploadedImages)) {
            $uploadedFile = $uploadedImages[$imageIndex];
            if (!empty($uploadedFile['name'])) {
                $variantImage = uploadInventoryImage($uploadedFile);
                if (!$variantImage) {
                    $variantImage = $imagePath; // Fallback to main image if upload fails
                }
            }
            $imageIndex++;
        }

        $isBookCategory = ($category_id == 4);

        insertInventoryVariant($conn, [
    'inventory_id' => $inventory_id,
    'variant'      => $isBookCategory ? trim($v['subject'] ?? '') : trim($v['variant'] ?? ''),  
    'image'        => $variantImage,
    'qty'          => (int)($v['qty'] ?? 0),
    'price'        => (float)($v['price'] ?? 0),
    'gender'       => $v['gender'] ?? 'Unisex',
    'title'        => $isBookCategory ? trim($v['title'] ?? '') : '',    // title only for book category
    'subject'      => $isBookCategory ? trim($v['subject'] ?? '') : ''   // subject only for book category
]);
    }

/* =========================
   HISTORY LOG
========================= */

logHistory(
    $conn,
    $user_id,
    'add',
    'inventory',
    $inventory_id,
    $item,                    // item_name (string)
    $category_id,             // category_id (int)
    array_map(function($v) {  // variants (array)
        return [
            'type'   => $v['subject'] ?? $v['variant'] ?? '',
            'qty'    => $v['qty'],
            'price'  => $v['price']
        ];
    }, $variants),
    ['grade_levels' => $grade_labels]
);

$conn->commit();

    echo json_encode([
        'status'  => 'success',
        'message' => 'Item saved successfully.'
    ]);

} catch (Exception $e) {

    $conn->rollback();

    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage()
    ]);
}