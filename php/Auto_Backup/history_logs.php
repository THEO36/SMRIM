<?php
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\IOFactory;

// === Ensure Backup Folder Exists ===
$backupFolder = dirname(__DIR__, 2) . "/backup_database/";
if (!is_dir($backupFolder)) {
    mkdir($backupFolder, 0777, true);
}
$excelFile = $backupFolder . "history_logs_database.xlsx";

// === Load or Create Excel ===
if (file_exists($excelFile)) {
    $spreadsheet = IOFactory::load($excelFile);
} else {
    $spreadsheet = new Spreadsheet();
}

// === Fetch Data ===
$sql = "SELECT 
            h.id, 
            COALESCE(u.username, CONCAT('User #', h.user_id)) AS user_name,
            h.action, 
            h.table_name, 
            h.record_id, 
            h.details, 
            h.created_at
        FROM history_log h
        LEFT JOIN user u ON h.user_id = u.id
        ORDER BY h.created_at ASC";

$result = $conn->query($sql);

// === Group by Month and Week ===
$logsByMonth = [];

while ($row = $result->fetch_assoc()) {
    $timestamp = strtotime($row['created_at']);

    $monthKey = date('F Y', $timestamp); // e.g. January 2026
    $weekStart = date('Y-m-d', strtotime('monday this week', $timestamp));
    $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));

    $logsByMonth[$monthKey][$weekStart]['week_end'] = $weekEnd;
    $logsByMonth[$monthKey][$weekStart]['logs'][] = $row;
}
$conn->close();

// === Action Color Helper ===
function getActionColor($action)
{
    $action = strtolower($action);
    return match (true) {
        str_contains($action, 'add'), str_contains($action, 'insert'), str_contains($action, 'create') => 'C8E6C9',
        str_contains($action, 'update'), str_contains($action, 'edit'), str_contains($action, 'modify') => 'FFF9C4',
        str_contains($action, 'delete'), str_contains($action, 'remove') => 'FFCDD2',
        str_contains($action, 'login'), str_contains($action, 'logout') => 'BBDEFB',
        default => 'E0E0E0',
    };
}

// === Details Formatter ===
function formatDetailsCell($sheet, $columnLetter, $details, $startRow)
{
    if (empty($details)) {
        $sheet->setCellValue("{$columnLetter}{$startRow}", 'No details');
        return 1;
    }

    $decoded = json_decode($details, true);

    if (!is_array($decoded)) {
        $sheet->setCellValue("{$columnLetter}{$startRow}", $details);
        return 1;
    }

    $sheet->setCellValue("{$columnLetter}{$startRow}", "Details:");
    $sheet->getStyle("{$columnLetter}{$startRow}")->getFont()->setBold(true);

    $r = $startRow + 1;

    $flattenJSON = function ($array, $prefix = '') use (&$flattenJSON, $sheet, &$r, $columnLetter) {
        foreach ($array as $key => $value) {
            $fullKey = $prefix ? "{$prefix}.{$key}" : $key;

            if (is_array($value)) {
                $flattenJSON($value, $fullKey);
            } else {
                $sheet->setCellValue("{$columnLetter}{$r}", "• {$fullKey}: {$value}");
                $sheet->getStyle("{$columnLetter}{$r}")->applyFromArray([
                    'font' => ['size' => 10],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_HAIR]],
                ]);
                $r++;
            }
        }
    };

    $flattenJSON($decoded);
    return $r - $startRow;
}

// === Header Style ===
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B5394']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
];

// === Create Monthly Sheets ===
foreach ($logsByMonth as $monthName => $weeks) {

    // Remove existing matching sheet
    foreach ($spreadsheet->getWorksheetIterator() as $existingSheet) {
        if ($existingSheet->getTitle() === $monthName) {
            $spreadsheet->removeSheetByIndex($spreadsheet->getIndex($existingSheet));
            break;
        }
    }

    $sheet = $spreadsheet->createSheet();
    $sheet->setTitle(substr($monthName, 0, 31));

    // Header
    $headers = ['ID', 'User', 'Action', 'Table', 'Record ID', 'Details', 'Date'];
    $sheet->fromArray($headers, NULL, 'A1');
    $sheet->getStyle('A1:G1')->applyFromArray($headerStyle);

    foreach (range('A', 'G') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $rowNum = 2;

    // === Weekly Sections Inside Month ===
    foreach ($weeks as $weekStart => $weekData) {

        $weekEnd = $weekData['week_end'];

        $startTime = strtotime($weekStart);
$endTime   = strtotime($weekEnd);

$startMonth = date('F', $startTime);
$endMonth   = date('F', $endTime);

$startYear = date('Y', $startTime);
$endYear   = date('Y', $endTime);

if ($startMonth !== $endMonth) {
    // Week crosses month boundary
    $formattedWeek = date('F j', $startTime) .
                     ' - ' .
                     date('F j, Y', $endTime);
} else {
    // Same month
    $formattedWeek = date('F j', $startTime) .
                     ' - ' .
                     date('j, Y', $endTime);
}

        // Week Label Row
        $sheet->setCellValue("A{$rowNum}", $formattedWeek);
        $sheet->mergeCells("A{$rowNum}:G{$rowNum}");

        $sheet->getStyle("A{$rowNum}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D9D9D9']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER
            ]
        ]);

        $rowNum++;

        foreach ($weekData['logs'] as $log) {

            $color = getActionColor($log['action']);

            $sheet->fromArray([
                $log['id'],
                $log['user_name'] ?: 'System',
                strtoupper($log['action']),
                $log['table_name'],
                $log['record_id'],
                '',
                date('Y-m-d H:i:s', strtotime($log['created_at']))
            ], NULL, "A{$rowNum}");

            $usedRows = formatDetailsCell($sheet, "F", $log['details'], $rowNum);

            $sheet->getStyle("A{$rowNum}:G" . ($rowNum + $usedRows - 1))->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $color]
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN
                    ]
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);

            $rowNum += $usedRows;
        }

        $rowNum++; // spacing after week
    }

    $sheet->setCellValue("A{$rowNum}", "Generated on: " . date('Y-m-d H:i:s'));
    $sheet->mergeCells("A{$rowNum}:G{$rowNum}");
}

// === Smart Save with Retry ===
$writer = new Xlsx($spreadsheet);
$maxRetries = 10;
$saved = false;

for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
    try {
        $writer->save($excelFile);
        $saved = true;
        break;
    } catch (Exception $e) {
        sleep(2);
    }
}

if (!$saved) {
    echo json_encode([
        "success" => false,
        "message" => "⚠️ Could not save. Please close 'history_logs_database.xlsx' and try again."
    ]);
    exit;
}

echo json_encode([
    "success" => true,
    "message" => "✅ Monthly history logs saved successfully.",
    "months_generated" => count($logsByMonth),
    "file" => basename($excelFile)
]);
exit;
?>