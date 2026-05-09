<?php
session_start();
require '../db_connect.php';

header('Content-Type: application/json');

// ================= FETCH =================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

  $res = $conn->query("SELECT last_number FROM receipt_counter WHERE id = 1");

  if ($res && $row = $res->fetch_assoc()) {

    echo json_encode([
      'success' => true,
      'last_number' => (int)$row['last_number'],
      'next_number' => (int)$row['last_number'] + 1
    ]);

  } else {


    $defaultStart = 0; 

    $stmt = $conn->prepare("
      INSERT INTO receipt_counter (id, last_number)
      VALUES (1, ?)
    ");
    $stmt->bind_param("i", $defaultStart);
    $stmt->execute();
    $stmt->close();

    echo json_encode([
      'success' => true,
      'last_number' => $defaultStart,
      'next_number' => $defaultStart + 1,
      'message' => 'Receipt counter initialized'
    ]);
  }

  exit;
}


// ================= UPDATE =================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // Allow users to update the receipt counter when editing requests
  // (removed strict admin-only check)

  $newNumber = isset($_POST['last_number']) ? (int)$_POST['last_number'] : 0;
  $checkUnique = isset($_POST['checkUnique']) && $_POST['checkUnique'] == '1';

  if ($newNumber < 1) {
    echo json_encode([
      'success' => false,
      'message' => 'Invalid receipt number'
    ]);
    exit;
  }

  // when asked to validate uniqueness, query the request table first
  if ($checkUnique) {
    $chk = $conn->prepare("SELECT 1 FROM request WHERE receipt_number = ? LIMIT 1");
    $chk->bind_param("s", $newNumber);
    $chk->execute();
    $reschk = $chk->get_result();
    if ($reschk->num_rows > 0) {
      echo json_encode([
        'success' => false,
        'message' => 'Receipt number already in use'
      ]);
      $chk->close();
      exit;
    }
    $chk->close();
  }

  $conn->begin_transaction();

  try {
    // 1️⃣ Check highest used receipt
    $res = $conn->query("
      SELECT MAX(CAST(receipt_number AS UNSIGNED)) AS max_used
      FROM request
    ");
    $row = $res->fetch_assoc();
    $maxUsed = (int)($row['max_used'] ?? 0);

    // 2️⃣ Update counter
    $stmt = $conn->prepare("
      UPDATE receipt_counter 
      SET last_number = ? 
      WHERE id = 1
    ");
    $stmt->bind_param("i", $newNumber);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    echo json_encode([
      'success' => true,
      'message' => 'Receipt counter updated',
      'last_number' => $newNumber,
      'next_number' => $newNumber + 1
    ]);

  } catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
      'success' => false,
      'message' => $e->getMessage()
    ]);
  }

  exit;
}
