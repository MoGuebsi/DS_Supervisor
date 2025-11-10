<?php
require_once 'db.php';

echo "Describing 'supervisors' table schema...\n";

$sql_describe = "DESCRIBE supervisors;";
$result = $conn->query($sql_describe);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        print_r($row);
        echo "\n";
    }
} else {
    echo "Error describing table: " . $conn->error . "\n";
}

$conn->close();
echo "Schema description completed.\n";
?>
