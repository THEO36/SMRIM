<?php
require_once 'db_connect.php';
require_once 'inventory_helpers.php';
header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Unknown error'];

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        throw new Exception('Invalid request payload.');
    }

    session_start();
    $user_id = intval($_SESSION['user_id'] ?? 0);
    if (!$user_id) {
        throw new Exception('User not logged in.');
    }

    /* ===============================
       FETCH ACTING USER
       =============================== */
    $stmt = $conn->prepare("SELECT username, role, id_number FROM user WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($username, $userRole, $id_number);
    $stmt->fetch();
    $stmt->close();

    /* =================================================
       DELETE VARIANT ONLY
       ================================================= */
    if (isset($input['variant_id'])) {

        $variant_id = intval($input['variant_id']);

        $stmt = $conn->prepare("
            SELECT iv.*, 
                   inv.item, 
                   inv.image AS inventory_image,
                   ic.name AS category_name
            FROM inventory_variants iv
            JOIN inventory inv ON iv.inventory_id = inv.id
            LEFT JOIN inventory_categories ic ON inv.category_id = ic.id
            WHERE iv.id=?
        ");
        $stmt->bind_param("i", $variant_id);
        $stmt->execute();
        $variant = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$variant) {
            throw new Exception('Variant not found.');
        }

        $variantImg = $variant['variant_image'] ?: $variant['inventory_image'];

        // Delete variant
        $stmt = $conn->prepare("DELETE FROM inventory_variants WHERE id=?");
        $stmt->bind_param("i", $variant_id);
        $stmt->execute();
        $stmt->close();

        // History details
        $details = [
            'performed_by' => compact('user_id', 'username', 'userRole', 'id_number'),
            'item' => $variant['item'],
            'category' => $variant['category_name'],
            'variant' => $variant['variant'],
            'gender' => $variant['gender'],
            'title' => $variant['title'],
            'subject' => $variant['subject'],
            'qty' => $variant['qty'],
            'price' => $variant['price'],
            'image' => $variantImg
        ];

        $stmt = $conn->prepare("
            INSERT INTO history_log (user_id, action, table_name, record_id, details)
            VALUES (?, 'delete', 'inventory_variants', ?, ?)
        ");
        $json = json_encode($details, JSON_UNESCAPED_UNICODE);
        $stmt->bind_param("iis", $user_id, $variant_id, $json);
        $stmt->execute();
        $stmt->close();

        echo json_encode(['status'=>'success','message'=>'Variant deleted successfully']);
        exit;
    }

    /* =================================================
       DELETE INVENTORY ITEM + RELATIONS
       ================================================= */
    if (isset($input['id'])) {

        $inventory_id = intval($input['id']);

        // Fetch item with category name
        $stmt = $conn->prepare("
            SELECT inv.*, ic.name AS category_name
            FROM inventory inv
            LEFT JOIN inventory_categories ic ON inv.category_id = ic.id
            WHERE inv.id=?
        ");
        $stmt->bind_param("i", $inventory_id);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$item) {
            throw new Exception('Item not found.');
        }

        /* --- Fetch variants for history --- */
        $variants = [];

        $stmt = $conn->prepare("
            SELECT id, variant, qty, price, variant_image, gender, title, subject
            FROM inventory_variants
            WHERE inventory_id=?
        ");
        $stmt->bind_param("i", $inventory_id);
        $stmt->execute();
        $res = $stmt->get_result();

        while ($v = $res->fetch_assoc()) {
            $variants[] = [
                'variant_id' => $v['id'],
                'variant' => $v['variant'],
                'gender' => $v['gender'],
                'title' => $v['title'],
                'subject' => $v['subject'],
                'qty' => $v['qty'],
                'price' => $v['price'],
                'image' => $v['variant_image'] ?: $item['image']
            ];
        }
        $stmt->close();

        /* --- DELETE (FK CASCADE already exists, but keeping clean manual order) --- */

        // Delete pivot grade levels
        $stmt = $conn->prepare("DELETE FROM inventory_grade_levels WHERE inventory_id=?");
        $stmt->bind_param("i", $inventory_id);
        $stmt->execute();
        $stmt->close();

        // Delete variants
        $stmt = $conn->prepare("DELETE FROM inventory_variants WHERE inventory_id=?");
        $stmt->bind_param("i", $inventory_id);
        $stmt->execute();
        $stmt->close();

        // Delete inventory item
        $stmt = $conn->prepare("DELETE FROM inventory WHERE id=?");
        $stmt->bind_param("i", $inventory_id);
        $stmt->execute();
        $stmt->close();

        /* --- HISTORY LOG --- */
        $details = [
            'performed_by' => compact('user_id', 'username', 'userRole', 'id_number'),
            'item' => $item['item'],
            'category' => $item['category_name'],
            'image' => $item['image'],
            'variants' => $variants
        ];

        $stmt = $conn->prepare("
            INSERT INTO history_log (user_id, action, table_name, record_id, details)
            VALUES (?, 'delete', 'inventory', ?, ?)
        ");
        $json = json_encode($details, JSON_UNESCAPED_UNICODE);
        $stmt->bind_param("iis", $user_id, $inventory_id, $json);
        $stmt->execute();
        $stmt->close();

        echo json_encode(['status'=>'success','message'=>'Item and related data deleted successfully']);
        exit;
    }

    throw new Exception('No valid identifier provided.');

} catch (Exception $e) {
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}