<?php
$backupFolder = "../backup_database/";
$excelFilePath = $backupFolder . "database.xlsx";

// Make sure folder exists
if (!is_dir($backupFolder)) {
    mkdir($backupFolder, 0777, true);
}

// If file doesn’t exist, return 404 (so JS can detect it)
if (!file_exists($excelFilePath)) {
    http_response_code(404);
    exit;
}

// ✅ If file exists, just respond with success
http_response_code(200);
exit;
?>
