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

$response = ['status' => 'error', 'message' => 'Unknown error'];

try {

    session_start();
    $user_id = intval($_SESSION['user_id'] ?? 0);
    if (!$user_id) {
        throw new Exception('User not logged in.');
    }

    /* ===============================
       FETCH USER INFO
    =============================== */
    $stmt = $conn->prepare("SELECT username, role, id_number FROM user WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($username, $userRole, $id_number);
    $stmt->fetch();
    $stmt->close();

    // 🔥 START TRANSACTION
    $conn->begin_transaction();

    /* =====================================================
       EDIT VARIANT ONLY
    ===================================================== */
    if (isset($_POST['edit_variant_only'])) {

        $variant_id   = intval($_POST['variant_id']);
        $inventory_id = intval($_POST['inventory_id']);

        $variant = trim($_POST['variant'] ?? 'Default');
        $qty     = intval($_POST['qty'] ?? 0);
        $price   = floatval($_POST['price'] ?? 0);

        $gender = ucfirst(strtolower(trim($_POST['gender'] ?? 'Unisex')));
        if (!in_array($gender, ['Male', 'Female', 'Unisex'])) {
            $gender = 'Unisex';
        }

        $title   = trim($_POST['title'] ?? '');
        $subject = trim($_POST['subject'] ?? '');

        // --------------------------------------------------
        // NEW VARIANT (id <= 0) HANDLING
        // --------------------------------------------------
        if ($variant_id <= 0) {
            // we treat this as adding the first/placeholder variant for an
            // inventory item that currently has no real rows.  We'll insert a
            // new record and return immediately so the JS loop can succeed.

            // fetch inventory info for defaults
            $stmt = $conn->prepare("SELECT category_id, image FROM inventory WHERE id = ?");
            $stmt->bind_param("i", $inventory_id);
            $stmt->execute();
            $stmt->bind_result($inv_category_id, $inv_image);
            $stmt->fetch();
            $stmt->close();

            $isBookCategory = intval($inv_category_id ?? 0) === 4;

            // base image is the inventory image unless overridden
            $img = $inv_image;
            if (!empty($_FILES['variant_image']['name'])) {
                try {
                    $img = uploadInventoryImage($_FILES['variant_image']);
                } catch (Exception $e) {
                    // fallback to inventory image if upload fails
                    $img = $inv_image;
                }
            }

            // determine value for variant column
            $dbVariant = $variant;
            if ($isBookCategory) {
                $dbVariant = $subject;
            }

            // insert the new variant
            $newVariantId = insertInventoryVariant($conn, [
                'inventory_id' => $inventory_id,
                'variant'      => $dbVariant,
                'image'        => $img,
                'qty'          => $qty,
                'price'        => $price,
                'gender'       => $gender,
                'title'        => $isBookCategory ? $title : '',
                'subject'      => $isBookCategory ? $subject : ''
            ]);

            // history log for addition
            logHistory(
                $conn,
                $user_id,
                'add',
                'inventory_variants',
                $newVariantId,
                '',
                $inv_category_id,
                [],
                ['added' => compact('dbVariant','qty','price','gender','title','subject','img')]
            );

            $conn->commit();
            echo json_encode(['status'=>'success','message'=>'Variant added','variant_id'=>$newVariantId]);
            exit;
        }

        /* --- Fetch previous variant (also grab category for logic) --- */
        $stmt = $conn->prepare("
            SELECT iv.*, inv.image AS inventory_image, inv.category_id, inv.item
            FROM inventory_variants iv
            JOIN inventory inv ON iv.inventory_id = inv.id
            WHERE iv.id = ?
        ");
        $stmt->bind_param("i", $variant_id);
        $stmt->execute();
        $prev = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$prev) throw new Exception('Variant not found.');

        $img = $prev['variant_image'] ?: $prev['inventory_image'];

        // determine if the parent item is a book (category_id 4)
        $isBookCategory = intval($prev['category_id'] ?? 0) === 4;   

        /* --- Image upload --- */
        if (!empty($_FILES['variant_image']['name'])) {
            try {
                $img = uploadInventoryImage($_FILES['variant_image']);
            } catch (Exception $e) {
                // keep old image if upload fails
            }
        }

        /* --- Update variant --- */
        // decide what to write into the `variant` column; for book categories
        // we treat that field as the subject, otherwise use the literal
        // variant name sent by the client.
        $dbVariant = $variant;
        if ($isBookCategory) {
            $dbVariant = $subject;
        }

        $stmt = $conn->prepare("
    UPDATE inventory_variants
    SET variant=?, qty=?, price=?, gender=?, title=?, subject=?, variant_image=?
    WHERE id=?
");
$stmt->bind_param(
    "sidssssi",
    $dbVariant,   // variant column value may differ for books
    $qty,
    $price,
    $gender,
    $title,      // title column
    $subject,    // subject column
    $img,
    $variant_id
);
        if (!$stmt->execute()) {
            throw new Exception('Update failed: ' . $stmt->error . ' | Variant ID: ' . $variant_id . ' | Inventory ID: ' . $inventory_id);
        }

        $stmt->close();

        /* --- Fetch inventory category_id for history log --- */
        $stmt = $conn->prepare("SELECT category_id FROM inventory WHERE id = ?");
        $stmt->bind_param("i", $inventory_id);
        $stmt->execute();
        $stmt->bind_result($inv_category_id);
        $stmt->fetch();
        $stmt->close();

        logHistory(
            $conn,
            $user_id,
            'edit',
            'inventory_variants',
            $variant_id,
            $prev['item'],      // item_name
            $inv_category_id,   // category_id
            [],                 // variants (empty for variant edit)
            [
                'previous' => $prev,
                'updated' => [
                    // record the actual DB value, not just what came from POST
                    'variant' => $dbVariant,
                    'qty' => $qty,
                    'price' => $price,
                    'gender' => $gender,
                    'title' => $title,
                    'subject' => $subject,
                    'image' => $img
                ]
            ]
        );

        $conn->commit();

        echo json_encode(['status'=>'success','message'=>'Variant updated']);
        exit;
    }

    /* =====================================================
       EDIT INVENTORY ITEM
    ===================================================== */

    $id   = intval($_POST['id']);
    $item = trim($_POST['item'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);

    if (!$id || !$item || !$category_id) {
        throw new Exception('Missing required fields.');
    }

    /* --- Fetch previous inventory --- */
    $stmt = $conn->prepare("
        SELECT inv.*, ic.name AS category_name
        FROM inventory inv
        LEFT JOIN inventory_categories ic ON inv.category_id = ic.id
        WHERE inv.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $prev = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$prev) throw new Exception('Item not found.');

    /* --- Image upload --- */
    $img = $prev['image'];
    if (!empty($_FILES['image']['name'])) {
        $img = uploadInventoryImage($_FILES['image']);
    }

    /* --- Update inventory --- */
    $stmt = $conn->prepare("
        UPDATE inventory
        SET item=?, category_id=?, image=?
        WHERE id=?
    ");
    $stmt->bind_param(
        "sisi",
        $item,
        $category_id,
        $img,
        $id
    );

    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }

    $stmt->close();

    /* =========================
   PREVENT DUPLICATE ON EDIT
========================= */

$stmt = $conn->prepare("
    SELECT id 
    FROM inventory 
    WHERE LOWER(item) = LOWER(?) 
    AND category_id = ?
    AND id != ?
    LIMIT 1
");

$stmt->bind_param("sii", $item, $category_id, $id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    throw new Exception("Another item with the same name already exists in this category.");
}

$stmt->close();

    /* =====================================================
       FIXED GRADE LEVEL UPDATE (CODE → ID CONVERSION)
    ===================================================== */

    $grade_codes = $_POST['grade_levels'] ?? [];
    $grade_ids = [];

    if (!empty($grade_codes) && is_array($grade_codes)) {

        foreach ($grade_codes as $code) {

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

    attachGradeLevels($conn, $id, array_unique($grade_ids));

    /* --- Get updated category_id for history --- */
    // (Already have $category_id from POST)

    /* --- History log --- */
    logHistory(
        $conn,
        $user_id,
        'edit',
        'inventory',
        $id,
        $item,
        $category_id,
        [],
        [
            'previous' => $prev,
            'updated' => [
                'item' => $item,
                'category_id' => $category_id,
                'image' => $img,
                'grade_levels' => $grade_codes
            ]
        ]
    );

    $conn->commit();

    echo json_encode([
        'status'=>'success',
        'message'=>'Item updated successfully'
    ]);

} catch (Exception $e) {

    $conn->rollback();

    echo json_encode([
        'status'=>'error',
        'message'=>$e->getMessage()
    ]);
}