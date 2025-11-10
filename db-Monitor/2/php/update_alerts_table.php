<?php
require_once 'db.php';

// Add is_handled column if it doesn't exist
$sql_is_handled = "ALTER TABLE alerts ADD COLUMN is_handled BOOLEAN DEFAULT FALSE";
if ($conn->query($sql_is_handled) === TRUE) {
    echo "Column 'is_handled' added successfully or already exists.<br>";
} else {
    echo "Error adding 'is_handled' column: " . $conn->error . "<br>";
}

// Add handled_by column if it doesn't exist
$sql_handled_by = "ALTER TABLE alerts ADD COLUMN handled_by VARCHAR(255) NULL";
if ($conn->query($sql_handled_by) === TRUE) {
    echo "Column 'handled_by' added successfully or already exists.<br>";
} else {
    echo "Error adding 'handled_by' column: " . $conn->error . "<br>";
}

// Add handled_at column if it doesn't exist
$sql_handled_at = "ALTER TABLE alerts ADD COLUMN handled_at DATETIME NULL";
if ($conn->query($sql_handled_at) === TRUE) {
    echo "Column 'handled_at' added successfully or already exists.<br>";
} else {
    echo "Error adding 'handled_at' column: " . $conn->error . "<br>";
}

$conn->close();
?>
