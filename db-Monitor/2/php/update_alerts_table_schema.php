<?php
/**
 * update_alerts_table_schema.php
 *
 * This script is responsible for updating the schema of the 'alerts' table
 * by adding new columns: 'is_handled', 'handled_by', and 'handled_at'.
 * It checks if the columns already exist before attempting to add them to prevent errors.
 */

// Include the database connection file
require_once 'db.php';

// Ensure $conn is available from db.php
global $conn;

// Define the new columns and their types
$columnsToAdd = [
    'is_handled' => 'BOOLEAN DEFAULT FALSE',
    'handled_by' => 'VARCHAR(255)',
    'handled_at' => 'DATETIME'
];

echo "Attempting to update 'alerts' table schema...\n";

foreach ($columnsToAdd as $columnName => $columnDefinition) {
    // Check if the column already exists using MySQL-specific query
    $columnExists = false;
    $checkColumnSql = "SHOW COLUMNS FROM alerts LIKE '$columnName'";
    $result = $conn->query($checkColumnSql);

    if ($result && $result->num_rows > 0) {
        $columnExists = true;
    }

    if (!$columnExists) {
        // SQL to add the column
        $sql = "ALTER TABLE alerts ADD COLUMN $columnName $columnDefinition;";
        
        if ($conn->query($sql)) {
            echo "Column '$columnName' added successfully to 'alerts' table.\n";
        } else {
            echo "Error adding column '$columnName': " . $conn->error . "\n";
        }
    } else {
        echo "Column '$columnName' already exists in 'alerts' table. Skipping.\n";
    }
}

// No need to close connection here, as it's managed by db.php for the application lifecycle.
// $conn->close(); // Do not uncomment this line unless you want to close the global connection.
echo "Schema update process completed.\n";

?>
