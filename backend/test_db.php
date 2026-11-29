<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

try {
    $stmt = $pdo->query('SELECT DATABASE() AS current_db, VERSION() AS server_version');
    $info = $stmt->fetch();

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

    echo "Connected successfully!\n";
    echo "Database: " . ($info['current_db'] ?? 'unknown') . "\n";
    echo "Server version: " . ($info['server_version'] ?? 'unknown') . "\n";
    echo "Tables/Views found (" . count($tables) . "): " . implode(', ', $tables) . "\n";
} catch (Throwable $e) {
    echo "Connection/query failed: " . $e->getMessage() . "\n";
    exit(1);
}
