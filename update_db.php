<?php
// Database updater migration script
require_once __DIR__ . '/inc/db.php';

echo "Reading db.sql...\n";
$sql = file_get_contents(__DIR__ . '/db.sql');

// Remove comments and split statements
$sql = preg_replace('/--.*\n/', '', $sql);
$statements = explode(';', $sql);

echo "Executing database migration statements...\n";
$successCount = 0;
$errorCount = 0;

// Temporary disable foreign keys during script execution
$conn->query("SET FOREIGN_KEY_CHECKS = 0;");

foreach ($statements as $stmtText) {
    $stmtText = trim($stmtText);
    if (empty($stmtText)) {
        continue;
    }
    if ($conn->query($stmtText)) {
        $successCount++;
    } else {
        echo "Error in statement: " . substr($stmtText, 0, 50) . "...\n";
        echo "Reason: " . $conn->error . "\n\n";
        $errorCount++;
    }
}

$conn->query("SET FOREIGN_KEY_CHECKS = 1;");

echo "Migration finished.\n";
echo "Successfully executed queries: {$successCount}\n";
echo "Failed queries: {$errorCount}\n";

if ($errorCount === 0) {
    echo "Database is fully set up and seeded.\n";
} else {
    echo "Warning: Database migration had errors.\n";
}
?>
