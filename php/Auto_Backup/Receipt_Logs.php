<?php
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\IOFactory;

/* ================================
   CREATE BACKUP FOLDER
================================ */

$backupFolder = dirname(__DIR__, 2) . "/backup_database/";
if (!is_dir($backupFolder)) {
    mkdir($backupFolder, 0777, true);
}

$printFile = $backupFolder . "Print_Receipt.xlsx";
$logFile   = $backupFolder . "ReceiptLog.xlsx";

/* ================================
   FETCH DATA
================================ */

$sql = "SELECT * FROM request ORDER BY date_requested ASC";
$result = $conn->query($sql);

$receipts = [];
while ($row = $result->fetch_assoc()) {
    $receipts[] = $row;
}
$conn->close();

/* ================================
   PRINT RECEIPT FILE
================================ */

if (file_exists($printFile)) {
    $printSpreadsheet = IOFactory::load($printFile);
} else {
    $printSpreadsheet = new Spreadsheet();
}

$printSheet = $printSpreadsheet->getActiveSheet();
$printSheet->setTitle("Print_Receipt");

/* START AT B2 */
$row = 2;

foreach ($receipts as $receipt) {

    $items = json_decode($receipt['request_data'], true);
    if (!is_array($items)) continue;

    $startRow = $row;

    /* =========================
       REQUESTER INFO (CORRECT LAYOUT)
    ========================== */

    // Row 1
    $printSheet->setCellValue("B{$row}", "Full Name:");
    $printSheet->setCellValue("C{$row}", $receipt['full_name'] ?: 'N/A');

    $printSheet->setCellValue("D{$row}", "Receipt #:");
    $printSheet->setCellValue("E{$row}", $receipt['receipt_number'] ?: 'N/A');
    $row++;

    // Row 2
    $printSheet->setCellValue("B{$row}", "School ID:");
    $printSheet->setCellValue("C{$row}", $receipt['school_id'] ?: 'N/A');

    $printSheet->setCellValue("D{$row}", "Gender:");
    $printSheet->setCellValue("E{$row}", $receipt['gender'] ?: 'N/A');
    $row++;

    // Row 3
    $printSheet->setCellValue("B{$row}", "Education Level:");
    $printSheet->setCellValue("C{$row}", $receipt['education_level'] ?: 'N/A');

    $printSheet->setCellValue("D{$row}", "Year/Grade:");
    $printSheet->setCellValue("E{$row}", $receipt['year'] ?: 'N/A');
    $row++;

    /* =========================
       ITEMS HEADER
    ========================== */

    $printSheet->setCellValue("B{$row}", "Qty");
    $printSheet->setCellValue("C{$row}", "Complete Description/Specification");
    $printSheet->setCellValue("D{$row}", "Unit Price");
    $printSheet->setCellValue("E{$row}", "Amount");
    $row++;

    /* =========================
       ITEMS
    ========================== */

    if (empty($items)) {

        $printSheet->setCellValue("B{$row}", "N/A");
        $printSheet->setCellValue("C{$row}", "N/A");
        $printSheet->setCellValue("D{$row}", "N/A");
        $printSheet->setCellValue("E{$row}", "N/A");
        $row++;

    } else {

        foreach ($items as $item) {

            $amount = $item['qty'] * $item['price'];

            $printSheet->setCellValue("B{$row}", $item['qty']);
            $printSheet->setCellValue("C{$row}", $item['item_name'] . " (" . $item['variant'] . ")");
            $printSheet->setCellValue("D{$row}", $item['price']);
            $printSheet->setCellValue("E{$row}", $amount);

            $row++;
        }
    }

    /* =========================
       TOTAL ROW
    ========================== */

    $printSheet->setCellValue("D{$row}", "TOTAL");
    $printSheet->setCellValue("E{$row}", $receipt['total'] ?: '0.00');
    $row++;

    $endRow = $row - 1;

    /* =========================
       BORDER PER RECEIPT
    ========================== */

    $printSheet->getStyle("B{$startRow}:E{$endRow}")
        ->getBorders()
        ->getAllBorders()
        ->setBorderStyle(Border::BORDER_THIN);

    /* =========================
       CENTER ALL DATA VALUES
    ========================== */

    $printSheet->getStyle("C{$startRow}:E{$endRow}")
        ->getAlignment()
        ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    /* Space between receipts */
    $row += 2;
}

/* ================================
   AUTO SIZE COLUMNS
================================ */

foreach (range('B','E') as $col) {
    $printSheet->getColumnDimension($col)->setAutoSize(true);
}

/* ================================
   RECEIPT LOG FILE
================================ */

if (file_exists($logFile)) {
    $logSpreadsheet = IOFactory::load($logFile);
} else {
    $logSpreadsheet = new Spreadsheet();
}

$logSheet = $logSpreadsheet->getActiveSheet();
$logSheet->setTitle("Receipt_Logs");

/* START AT B2 */
$logSheet->fromArray(
    ["Item (Variant)", "Receipt #", "Amount", "Date"],
    NULL,
    "B2"
);

$logSheet->getStyle("B2:E2")->getFont()->setBold(true);

$logRow = 3;

foreach ($receipts as $receipt) {

    $items = json_decode($receipt['request_data'], true);
    if (!is_array($items)) continue;

    foreach ($items as $item) {

        $amount = $item['qty'] * $item['price'];
        $date = date("n/j/Y", strtotime($receipt['date_requested']));

        $logSheet->setCellValue("B{$logRow}", $item['item_name'] . " (" . $item['variant'] . ")");
        $logSheet->setCellValue("C{$logRow}", $receipt['receipt_number']);
        $logSheet->setCellValue("D{$logRow}", $amount);
        $logSheet->setCellValue("E{$logRow}", $date);

        $logRow++;
    }
}

/* ================================
   STYLE LOG FILE
================================ */

foreach (range('B','E') as $col) {
    $logSheet->getColumnDimension($col)->setAutoSize(true);
}

$lastLogRow = $logSheet->getHighestRow();

$logSheet->getStyle("B2:E{$lastLogRow}")
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN);

/* ================================
   SAVE FILES
================================ */

(new Xlsx($printSpreadsheet))->save($printFile);
(new Xlsx($logSpreadsheet))->save($logFile);

echo json_encode([
    "success" => true,
    "message" => "Receipt backup completed successfully."
]);
exit;
?>