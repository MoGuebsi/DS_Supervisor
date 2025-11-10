<?php
require_once 'db.php';

$sql = "ALTER TABLE sensor_data ADD COLUMN server_id VARCHAR(255) NOT NULL DEFAULT 'server1' AFTER id";

if ($conn->query($sql) === TRUE) {
    echo "Column 'server_id' added to 'sensor_data' table successfully.";
} else {
    echo "Error adding column: " . $conn->error;
}

$conn->close();
?>
