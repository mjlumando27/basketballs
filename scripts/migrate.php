<?php
// Simple migration runner: php scripts/migrate.php

require_once __DIR__ . '/../lib/Database.php';

function runMigrations(): void {
    $pdo = Database::getConnection();
    $migrationsDir = __DIR__ . '/../migrations';
    $files = glob($migrationsDir . '/*.sql');
    sort($files);

    $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (id INT AUTO_INCREMENT PRIMARY KEY, filename VARCHAR(255) UNIQUE, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');

    $stmt = $pdo->query('SELECT filename FROM migrations');
    $applied = array_column($stmt->fetchAll(), 'filename');

    foreach ($files as $file) {
        $filename = basename($file);
        if (in_array($filename, $applied, true)) {
            echo "Skipping $filename (already applied)\n";
            continue;
        }
        $sql = file_get_contents($file);
        $pdo->beginTransaction();
        try {
            $pdo->exec($sql);
            $ins = $pdo->prepare('INSERT INTO migrations (filename) VALUES (?)');
            $ins->execute([$filename]);
            $pdo->commit();
            echo "Applied $filename\n";
        } catch (Throwable $e) {
            $pdo->rollBack();
            fwrite(STDERR, "Migration failed for $filename: " . $e->getMessage() . "\n");
            exit(1);
        }
    }
    echo "All migrations up to date.\n";
}

runMigrations();


