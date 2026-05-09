<?php
session_start();
require_once "db_connect.php";
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$requestId = $data['request_id'];
$newStatus = $data['status'];
$receiptNo = $data['receipt_no'] ?? null;

if ($newStatus === 'accepted' && !$receiptNo) {
  echo json_encode(['success' => false, 'message' => 'Receipt number required for acceptance.']);
  exit;
}

$conn->begin_transaction();
try {
  if ($newStatus === 'rejected') {
    // Add back stock to inventory_variants before rejecting
    $itemsStmt = $conn->prepare("SELECT inventory_id, variant_id, qty FROM request_items WHERE request_id = ?");
    $itemsStmt->bind_param("i", $requestId);
    $itemsStmt->execute();
    $items = $itemsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($items as $item) {
      $addBackStmt = $conn->prepare("UPDATE inventory_variants SET qty = qty + ? WHERE id = ?");
      $addBackStmt->bind_param("ii", $item['qty'], $item['variant_id']);
      $addBackStmt->execute();
      $addBackStmt->close();
    }
    $itemsStmt->close();

    // Update request status to rejected
    $stmt = $conn->prepare("UPDATE request SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $newStatus, $requestId);
    $stmt->execute();

    $conn->commit();
    echo json_encode(['success' => true]);
    exit;
  }

  // Update request
  $stmt = $conn->prepare("UPDATE request SET status = ?, receipt_number = ? WHERE id = ?");
  $stmt->bind_param("ssi", $newStatus, $receiptNo, $requestId);
  $stmt->execute();

  // Removed stock deduction for accepted since it already happens elsewhere

  // Update receipt counter to current accepted receipt number if numeric
  if ($receiptNo && is_numeric($receiptNo)) {
    $receiptInt = (int)$receiptNo;
    $counterStmt = $conn->prepare("UPDATE receipt_counter SET last_number = ? WHERE id = 1 AND last_number < ?");
    $counterStmt->bind_param("ii", $receiptInt, $receiptInt);
    $counterStmt->execute();
    $counterStmt->close();
  }

  $conn->commit();
  echo json_encode(['success' => true]);
} catch (Exception $e) {
  $conn->rollback();
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>