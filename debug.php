<?php
require_once __DIR__ . '/config/database.php';

try {
    $pdo = db();
    echo "Connected to: ";
    echo $pdo->query("SELECT DATABASE()")->fetchColumn();
    echo "\n\n";

    $count = $pdo->query("SELECT COUNT(*) FROM programs")->fetchColumn();
    echo "Programs count: $count\n\n";

    if ($count > 0) {
        $rows = $pdo->query("SELECT program_id, program_name FROM programs ORDER BY program_name LIMIT 5")->fetchAll();
        foreach ($rows as $r) {
            echo $r['program_id'] . ' - ' . $r['program_name'] . "\n";
        }
    } else {
        echo "Table is empty.\n";
    }
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
