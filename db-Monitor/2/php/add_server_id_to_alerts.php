<?php
require_once 'db.php';

$sql = "ALTER TABLE alerts ADD COLUMN server_id VARCHAR(255) NOT NULL DEFAULT 'server1' AFTER sensor_data_id";

if ($conn->query($sql) === TRUE) {
    echo "Column 'server_id' added to 'alerts' table successfully.";
} else {
    echo "Error adding column: " . $conn->error;
}

$conn->close();
?>
