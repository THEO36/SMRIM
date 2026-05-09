<?php

/**
 * inventory_helpers.php
 *
 * Centralized helper functions for inventory-related operations.
 * Must be REQUIRED by other PHP scripts.
 *
 * ❌ No direct output
 * ❌ No session handling
 * ❌ No POST/GET usage
 */

/* =====================================================
   GRADE LEVEL HELPERS
===================================================== */

function getGradeLabelsByIds($conn, array $ids) {
    if (empty($ids)) return [];

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $stmt = $conn->prepare("
        SELECT id, code, label
        FROM grade_levels
        WHERE id IN ($placeholders)
    ");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();

    $labels = [];
    while ($row = $result->fetch_assoc()) {
        $labels[$row['id']] = $row['label'] ?: $row['code'];
    }

    $stmt->close();
    return $labels;
}

/* =====================================================
   INVENTORY FETCH HELPERS (UPDATED)
===================================================== */

function getInventoryById(mysqli $conn, int $inventory_id): ?array {
    $stmt = $conn->prepare("
        SELECT i.*, c.name AS category_name
        FROM inventory i
        LEFT JOIN inventory_categories c ON i.category_id = c.id
        WHERE i.id = ?
    ");
    $stmt->bind_param("i", $inventory_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res->fetch_assoc();
    $stmt->close();
    return $data ?: null;
}

function inventoryExists(mysqli $conn, int $inventory_id): bool {
    $stmt = $conn->prepare("SELECT id FROM inventory WHERE id = ?");
    $stmt->bind_param("i", $inventory_id);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    return $exists;
}

function fetchAllInventory(mysqli $conn): array {

    $sql = "
        SELECT 
            i.id AS inventory_id,
            i.item,
            i.image,
            i.date_added,
            i.created_at,
            i.updated_at,
            c.id AS category_id,
            c.name AS category_name,

            v.id AS variant_id,
            v.variant,
            v.variant_image,
            v.qty,
            v.price,
            v.gender,
            v.title,
            v.subject,

            COALESCE(GROUP_CONCAT(DISTINCT gl.code), '') AS grade_levels

        FROM inventory i
        LEFT JOIN inventory_categories c ON i.category_id = c.id
        LEFT JOIN inventory_variants v ON v.inventory_id = i.id
        LEFT JOIN inventory_grade_levels igl ON igl.inventory_id = i.id
        LEFT JOIN grade_levels gl ON gl.id = igl.grade_level_id
        GROUP BY i.id, v.id
        ORDER BY i.created_at DESC
    ";

    $result = $conn->query($sql);
    if (!$result) return [];

    $items = [];

    while ($row = $result->fetch_assoc()) {

        $inventoryId = (int)$row['inventory_id'];

        if (!isset($items[$inventoryId])) {
            $items[$inventoryId] = [
                'id' => $inventoryId,
                'category_id' => $row['category_id'],
                'category' => $row['category_name'],
                'item' => $row['item'],
                'image' => $row['image'] ?: 'https://via.placeholder.com/120',
                'date_added' => $row['date_added'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
                'variants' => [],
                'grade_levels' => $row['grade_levels']
                    ? explode(',', $row['grade_levels'])
                    : []
            ];
        }

        if ($row['variant_id']) {
            $items[$inventoryId]['variants'][] = [
                'id' => (int)$row['variant_id'],
                'variant' => $row['variant'] ?: 'Default',
                'image' => $row['variant_image'] ?: $row['image'],
                'qty' => (int)$row['qty'],
                'price' => (float)$row['price'],
                'gender' => $row['gender'] ?: 'Unisex',
                'title' => $row['title'],
                'subject' => $row['subject']
            ];
        }
    }

    return array_values($items);
}

/* =====================================================
   VARIANT HELPERS (UNCHANGED)
===================================================== */

function getVariantById(mysqli $conn, int $variant_id): ?array {
    $stmt = $conn->prepare("
        SELECT iv.*, 
               i.item, 
               i.image AS inventory_image,
               c.name AS category_name
        FROM inventory_variants iv
        JOIN inventory i ON iv.inventory_id = i.id
        LEFT JOIN inventory_categories c ON i.category_id = c.id
        WHERE iv.id = ?
    ");
    $stmt->bind_param("i", $variant_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res->fetch_assoc();
    $stmt->close();
    return $data ?: null;
}

function getVariantsByInventory(mysqli $conn, int $inventory_id): array {
    $stmt = $conn->prepare("SELECT * FROM inventory_variants WHERE inventory_id = ?");
    $stmt->bind_param("i", $inventory_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $variants = [];
    while ($row = $res->fetch_assoc()) {
        $variants[] = $row;
    }

    $stmt->close();
    return $variants;
}

/* =====================================================
   GRADE LEVEL HELPERS (UNCHANGED)
===================================================== */

function getInventoryGradeLevels(mysqli $conn, int $inventory_id): array {
    $stmt = $conn->prepare("
        SELECT gl.id, gl.code, gl.label
        FROM inventory_grade_levels igl
        JOIN grade_levels gl ON igl.grade_level_id = gl.id
        WHERE igl.inventory_id = ?
    ");
    $stmt->bind_param("i", $inventory_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $grades = [];
    while ($row = $res->fetch_assoc()) {
        $grades[] = $row;
    }

    $stmt->close();
    return $grades;
}

function attachGradeLevels(mysqli $conn, int $inventory_id, array $grade_level_ids): void {

    $stmt = $conn->prepare("DELETE FROM inventory_grade_levels WHERE inventory_id = ?");
    $stmt->bind_param("i", $inventory_id);
    $stmt->execute();
    $stmt->close();

    if (empty($grade_level_ids)) return;

    $stmt = $conn->prepare("
        INSERT INTO inventory_grade_levels (inventory_id, grade_level_id)
        VALUES (?, ?)
    ");

    foreach ($grade_level_ids as $gid) {
        $gid = (int)$gid;
        if ($gid <= 0) continue;

        $stmt->bind_param("ii", $inventory_id, $gid);
        $stmt->execute();
    }

    $stmt->close();
}

/* =====================================================
   UPDATED INSERT INVENTORY (CATEGORY_ID)
===================================================== */

function insertInventory(
    mysqli $conn,
    int $category_id,
    string $item_name,
    string $image_path
): int {

    $today = date('Y-m-d');

    $stmt = $conn->prepare("
        INSERT INTO inventory (category_id, item, image, date_added)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param("isss",
        $category_id,
        $item_name,
        $image_path,
        $today
    );

    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $id = $conn->insert_id;
    $stmt->close();

    return (int)$id;
}

/* =====================================================
   IMAGE UPLOAD HELPER
===================================================== */

function uploadInventoryImage(array $file): string {

    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Invalid image upload.");
    }

    $uploadDir = __DIR__ . "/../uploads/";

    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid("item_", true) . "." . $extension;

    $targetPath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception("Failed to move uploaded file.");
    }

    // return relative path for database
    return "uploads/" . $filename;
}

/* =====================================================
   INSERT INVENTORY VARIANT
===================================================== */

function insertInventoryVariant(mysqli $conn, array $data): int {

    $stmt = $conn->prepare("
        INSERT INTO inventory_variants
        (inventory_id, variant, variant_image, qty, price, gender, title, subject)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "issidsss",
        $data['inventory_id'],
        $data['variant'],
        $data['image'],
        $data['qty'],
        $data['price'],
        $data['gender'],
        $data['title'],
        $data['subject']
    );

    if (!$stmt->execute()) {
        throw new Exception("Variant insert failed: " . $stmt->error);
    }

    $variant_id = $conn->insert_id;
    $stmt->close();

    return (int)$variant_id;
}

/* =====================================================
   EXISTENCE CHECK (UPDATED)
===================================================== */

function inventoryExistsByName(
    mysqli $conn,
    string $item_name,
    int $category_id,
    ?int $exclude_id = null
): bool {

    if ($exclude_id !== null) {
        $stmt = $conn->prepare("
            SELECT id FROM inventory
            WHERE item = ? AND category_id = ? AND id != ?
        ");
        $stmt->bind_param("sii", $item_name, $category_id, $exclude_id);
    } else {
        $stmt = $conn->prepare("
            SELECT id FROM inventory
            WHERE item = ? AND category_id = ?
        ");
        $stmt->bind_param("si", $item_name, $category_id);
    }

    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();

    return $exists;
}

/* =====================================================
   IMAGE HELPERS
===================================================== */

function getInventoryImage(mysqli $conn, int $inventory_id): string {
    $stmt = $conn->prepare("SELECT image FROM inventory WHERE id = ?");
    $stmt->bind_param("i", $inventory_id);
    $stmt->execute();
    $stmt->bind_result($image);
    $stmt->fetch();
    $stmt->close();
    return $image ?: '';
}

/* =====================================================
   HISTORY HELPER (IMPROVED FOR INVENTORY)
===================================================== */

function logHistory(
    mysqli $conn,
    int $user_id,
    string $action,
    string $table_name,
    int $record_id,
    string $item_name,
    int $category_id,
    array $variants = [],
    array $extra = []
): void {

    // Fetch category name for variant label mapping
    $categoryName = 'Miscellaneous';
    $stmt = $conn->prepare("SELECT name FROM inventory_categories WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $stmt->bind_result($fetchedName);
        if ($stmt->fetch()) {
            $categoryName = $fetchedName;
        }
        $stmt->close();
    }

    /*
        Category-based variant label
    */
    $variantLabelMap = [
        'School Supplies'   => 'Types',
        'School Accessories'=> 'Styles',
        'Uniform'           => 'Sizes',
        'Book'              => 'Subject',
        'Miscellaneous'     => 'Options'
    ];

    $variantLabel = $variantLabelMap[$categoryName] ?? 'Variants';

    /*
        Structure the history details
    */
    $details = [
        'action_type' => $action,
        'item'        => $item_name,
        'category_id' => $category_id
    ];

    // Only add variant label if there are variants
    if (!empty($variants)) {
        $details[$variantLabel] = $variants;
    }

    // Merge extra data (for edit previous/updated etc.)
    if (!empty($extra)) {
        $details = array_merge($details, $extra);
    }

    $json = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

    $stmt = $conn->prepare("
        INSERT INTO history_log (user_id, action, table_name, record_id, details)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->bind_param("issis",
        $user_id,
        $action,
        $table_name,
        $record_id,
        $json
    );

    $stmt->execute();
    $stmt->close();
}