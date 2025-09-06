<?php
// Complete database reset and migration runner
// Run this to reset everything and start fresh

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Database.php';

function resetAndMigrate(): void {
    try {
        $pdo = Database::getConnection();
        
        echo "Starting database reset and migration...\n";
        
        // Read the complete schema file
        $schemaFile = __DIR__ . '/../migrations/000_complete_schema.sql';
        if (!file_exists($schemaFile)) {
            throw new Exception("Schema file not found: $schemaFile");
        }
        
        $sql = file_get_contents($schemaFile);
        if ($sql === false) {
            throw new Exception("Failed to read schema file");
        }
        
        // Execute the complete schema
        $pdo->exec($sql);
        
        echo "Database reset and migration completed successfully!\n";
        echo "Default admin created: admin@example.com / admin123\n";
        echo "You can now access the application.\n";
        
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}

resetAndMigrate();
