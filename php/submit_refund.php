<?php
header('Content-Type: application/json');
require 'db_connect.php';
session_start();

// Current user processing the refund
$refunded_by = $_SESSION['user_id'] ?? null;

// Inputs
$request_id = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
$reason = trim($_POST['refund_reason'] ?? '');
$return_to_inventory = !empty($_POST['return_to_inventory']);

if ($request_id <= 0 || $reason === '') {
    echo json_encode(['success' => false, 'message' => 'Missing request ID or refund reason.']);
    exit;
}

// 1. Check request existence and status
$checkStmt = $conn->prepare("SELECT is_refunded, request_data FROM request WHERE id = ?");
$checkStmt->bind_param("i", $request_id);
$checkStmt->execute();
$requestRow = $checkStmt->get_result()->fetch_assoc();
$checkStmt->close();

if (!$requestRow) {
    echo json_encode(['success' => false, 'message' => 'Request not found.']);
    exit;
}

if ((int)$requestRow['is_refunded'] === 1) {
    echo json_encode(['success' => false, 'message' => 'This request has already been refunded.']);
    exit;
}

$conn->begin_transaction();

try {
    // 2. Log refund in request_refunds
    $ins = $conn->prepare("
        INSERT INTO request_refunds (request_id, refunded_by, refund_reason, refund_date)
        VALUES (?, ?, ?, NOW())
    ");
    $ins->bind_param("iis", $request_id, $refunded_by, $reason);
    $ins->execute();
    $ins->close();

    // 3. Update request status to refunded
    $updReq = $conn->prepare("UPDATE request SET is_refunded = 1 WHERE id = ?");
    $updReq->bind_param("i", $request_id);
    $updReq->execute();
    $updReq->close();

    // 4. Return items to inventory
    if ($return_to_inventory) {
        $items = json_decode($requestRow['request_data'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON in request_data.');
        }

        if (is_array($items)) {
            foreach ($items as $item) {
                $qty = isset($item['qty']) ? (int)$item['qty'] : 0;
                $variant_id = isset($item['variant_id']) ? (int)$item['variant_id'] : null;
                $inventory_id = isset($item['inventory_id']) ? (int)$item['inventory_id'] : null;

                if ($qty <= 0) continue;

                if ($variant_id) {
                    // Update inventory_variants
                    $updVariant = $conn->prepare("UPDATE inventory_variants SET qty = qty + ? WHERE id = ?");
                    $updVariant->bind_param("ii", $qty, $variant_id);
                    $updVariant->execute();
                    $updVariant->close();
                } elseif ($inventory_id) {
                    // Update main inventory if no variant
                    $updInventory = $conn->prepare("UPDATE inventory SET qty = qty + ? WHERE id = ?");
                    $updInventory->bind_param("ii", $qty, $inventory_id);
                    $updInventory->execute();
                    $updInventory->close();
                }
            }
        }
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Refund processed successfully.']);
    exit;

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
?>
