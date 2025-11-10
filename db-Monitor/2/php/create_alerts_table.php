<?php
require_once 'db.php';

$sql = "CREATE TABLE alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sensor_data_id INT,
    server_id VARCHAR(255),
    sensor_name VARCHAR(255),
    value VARCHAR(255),
    severity VARCHAR(50),
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_handled BOOLEAN DEFAULT FALSE,
    handled_by VARCHAR(255) NULL,
    handled_at TIMESTAMP NULL,
    FOREIGN KEY (sensor_data_id) REFERENCES sensor_data(id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'alerts' created successfully.";
} else {
    echo "Error creating table: " . $conn->error;
}

$conn->close();
?>
