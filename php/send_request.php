<?php
session_start();
require_once "db_connect.php";
header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$response = [
    "status"  => "error",
    "message" => "Something went wrong.",
    "skipped" => []
];

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "User not logged in."]);
    exit;
}

$userId   = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'Unknown';
$role     = $_SESSION['role'] ?? 'N/A';
$idNumber = $_SESSION['id_number'] ?? 'N/A';

try {
    $data = json_decode(file_get_contents("php://input"), true);
    if (!$data || empty($data['request_data'])) {
        throw new Exception("Invalid or empty request data.");
    }

    $conn->begin_transaction();
    
    // Check if receipt_no is provided in payload
    $receiptNumber = $data['receipt_no'] ?? null;
    
    // For new requests, set to NULL (no receipt yet)
    if (empty($receiptNumber)) {
        $receiptNumber = null;
    } else {
        // If receipt_no is provided, verify it's not already used
        $receiptNumber = trim($receiptNumber);
        $checkExisting = $conn->prepare("
            SELECT id FROM request 
            WHERE receipt_number = ?
            LIMIT 1
        ");
        $checkExisting->bind_param("s", $receiptNumber);
        $checkExisting->execute();
        if ($checkExisting->get_result()->num_rows > 0) {
            throw new Exception("Receipt number already exists.");
        }
        $checkExisting->close();
    }


    /* =============================
       Normalize request fields
    ============================== */
    $requesterType  = $data['requester_type'] ?? 'student';

    $fullName       = $data['full_name'] ?? null;
    $schoolId       = $data['school_id'] ?? null;
    $educationLevel = $data['education_level'] ?? null;
    $course         = $data['course'] ?? null;
    $year           = $data['year'] ?? null;

    $department     = $data['department'] ?? null;
    $position       = $data['position'] ?? null;

   
    if ($requesterType !== 'student' || $educationLevel !== 'College') {
        $course = null;
    }

    $requestText = $data['request_text'] ?? '';
    $totalPrice  = floatval($data['total'] ?? 0);

    /* =============================
       Clean request_data JSON
    ============================== */
    $cleanItems = array_map(function ($item) {
        unset($item['variant_id']);
        return $item;
    }, $data['request_data']);

    $requestDataJson = json_encode($cleanItems, JSON_UNESCAPED_UNICODE);

    /* =============================
       Set status to pending for new requests
    ============================== */
    $status = 'pending';

    /* =============================
       Insert main request
    ============================== */
    $stmt = $conn->prepare("
    INSERT INTO request
    (receipt_number, status, user_id, requester_type, full_name, school_id, education_level,
    course, year, department, position,
    request_data, request_text, total)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

    $stmt->bind_param(
    "sssssssssssssd",
    $receiptNumber,  // Now NULL
    $status,         // 'pending'
    $userId,
    $requesterType,
    $fullName,
    $schoolId,
    $educationLevel,
    $course,
    $year,
    $department,
    $position,
    $requestDataJson,
    $requestText,
    $totalPrice
);

    $stmt->execute();
    $requestId = $conn->insert_id;
    $stmt->close();

    /* =============================
       Insert request items
    ============================== */
    $itemStmt = $conn->prepare("
        INSERT INTO request_items
        (request_id, inventory_id, variant_id, qty, price, image,
         variant_image, item_name, variant_name, type, gender)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($data['request_data'] as $item) {
        $inventoryId  = intval($item['inventory_id']);
        $variantId    = isset($item['variant_id']) && $item['variant_id'] > 0 ? intval($item['variant_id']) : null;
        $qty          = intval($item['qty']);
        $price        = floatval($item['price'] ?? 0);
        $image        = $item['image'] ?? null;
        $variantImage = $item['variant_image'] ?? null;
        $itemName     = $item['item_name'] ?? null;
        $variantName  = $item['variant'] ?? null;
        $type         = $item['type'] ?? null;
        $itemGender   = $item['gender'] ?? null;

        // if type was sent as numeric id (legacy) convert to name
        if (is_numeric($type)) {
            $catStmt = $conn->prepare("SELECT name FROM inventory_categories WHERE id = ? LIMIT 1");
            $catStmt->bind_param("i", $type);
            $catStmt->execute();
            $catRes = $catStmt->get_result()->fetch_assoc();
            if ($catRes && !empty($catRes['name'])) {
                $type = $catRes['name'];
            }
            $catStmt->close();
        }

        if ($qty <= 0) continue;

        /* Stock check */
        if ($variantId) {
            $q = $conn->prepare("SELECT qty FROM inventory_variants WHERE id = ?");
            $q->bind_param("i", $variantId);
        } else {
            $q = $conn->prepare("SELECT id, qty FROM inventory_variants WHERE inventory_id = ? LIMIT 1");
            $q->bind_param("i", $inventoryId);
        }

        $q->execute();
        $res = $q->get_result()->fetch_assoc();
        $q->close();

        if (!$res || $res['qty'] < $qty) {
            $response['skipped'][] = [
                "inventory_id" => $inventoryId,
                "variant_id"   => $variantId,
                "requested"    => $qty,
                "available"    => $res['qty'] ?? 0
            ];
            continue;
        }

        $actualVariantId = $variantId ?? $res['id'];

        $upd = $conn->prepare("UPDATE inventory_variants SET qty = qty - ? WHERE id = ?");
        $upd->bind_param("ii", $qty, $actualVariantId);
        $upd->execute();
        $upd->close();

        $itemStmt->bind_param(
            "iiidsssssss",
            $requestId,
            $inventoryId,
            $actualVariantId,
            $qty,
            $price,
            $image,
            $variantImage,
            $itemName,
            $variantName,
            $type,
            $itemGender
        );

        $itemStmt->execute();
    }

    $itemStmt->close();
    $conn->commit();

    $response["status"]  = "success";
    $response["message"] = "Request saved successfully (Receipt No: $receiptNumber)";

} catch (Throwable $e) {
    $conn->rollback();
    $response["status"]  = "error";
    $response["message"] = $e->getMessage();
}

echo json_encode($response);
