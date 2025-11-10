<?php
require_once 'db.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "CREATE TABLE IF NOT EXISTS history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    server_id VARCHAR(255) NOT NULL,
    timestamp DATETIME NOT NULL,
    Temperature DECIMAL(5,2),
    Airflow DECIMAL(5,2),
    Vibration DECIMAL(5,2),
    Gas DECIMAL(5,2),
    PowerDrawal DECIMAL(5,2),
    Humidity DECIMAL(5,2),
    severity VARCHAR(50),
    alert_details TEXT,
    alerting_sensors TEXT,
    INDEX(server_id),
    INDEX(timestamp),
    INDEX(severity)
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'history' created successfully or already exists.";
} else {
    echo "Error creating table: " . $conn->error;
}

$conn->close();
?>
