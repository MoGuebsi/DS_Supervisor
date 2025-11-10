<?php
header('Content-Type: application/json');

require_once 'db.php';

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

try {
    // Get parameters from the request
    $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : null;
    $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : null;
    $statusFilter = isset($_GET['status']) ? $_GET['status'] : null;
    $latestTimestamp = isset($_GET['latest_timestamp']) ? $_GET['latest_timestamp'] : null;
    $server_id = isset($_GET['server_id']) ? $_GET['server_id'] : null;

    // Temporary logging for debugging
    error_log("get_history.php: Request received. latestTimestamp: " . ($latestTimestamp ?? 'NULL') . ", server_id: " . ($server_id ?? 'NULL'));

    // Sensor value filters (these will still apply to the raw sensor data in history table)
    $filters = [
        'min_temp' => 'Temperature >= ?',
        'max_temp' => 'Temperature <= ?',
        'min_airflow' => 'Airflow >= ?',
        'max_airflow' => 'Airflow <= ?',
        'min_vibration' => 'Vibration >= ?',
        'max_vibration' => 'Vibration <= ?',
        'min_gas' => 'Gas >= ?',
        'max_gas' => 'Gas <= ?',
        'min_powerdrawal' => 'PowerDrawal >= ?',
        'max_powerdrawal' => 'PowerDrawal <= ?',
        'min_humidity' => 'Humidity >= ?',
        'max_humidity' => 'Humidity <= ?',
    ];

    // Base SQL query for the history table
    $sql = "SELECT * FROM history";

    $conditions = [];
    $params = [];
    $types = '';

    if ($server_id) {
        $conditions[] = "server_id = ?";
        $params[] = $server_id;
        $types .= 's';
    }

    if ($latestTimestamp) {
        $conditions[] = "timestamp > ?";
        $params[] = $latestTimestamp;
        $types .= 's';
    } elseif ($startDate && $endDate) {
        $conditions[] = "timestamp BETWEEN ? AND ?";
        $params[] = $startDate . ' 00:00:00';
        $params[] = $endDate . ' 23:59:59';
        $types .= 'ss';
    } elseif ($startDate) {
        $conditions[] = "timestamp >= ?";
        $params[] = $startDate . ' 00:00:00';
        $types .= 's';
    } elseif ($endDate) {
        $conditions[] = "timestamp <= ?";
        $params[] = $endDate . ' 23:59:59';
        $types .= 's';
    }

    // Add sensor value filters
    foreach ($filters as $key => $condition) {
        if (isset($_GET[$key]) && $_GET[$key] !== '') {
            $conditions[] = $condition;
            $params[] = $_GET[$key];
            $types .= 'd'; // Assuming numeric values
        }
    }

    // Add status filter
    if ($statusFilter && in_array($statusFilter, ['normal', 'warning', 'critical'])) {
        $conditions[] = "severity = ?";
        $params[] = $statusFilter;
        $types .= 's';
    }

    // Build the final query
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sql .= " ORDER BY timestamp DESC, id DESC";

    // Only apply a limit if no specific time range or latest timestamp is given
    if (!$startDate && !$endDate && !$latestTimestamp) {
        $sql .= " LIMIT 100";
    }

    $stmt = $conn->prepare($sql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $logs = [];
    $logCount = 0;
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row; // All necessary data is already in the history table
        if ($logCount < 5) { // Log first 5 timestamps for debugging
            error_log("get_history.php: Fetched log timestamp: " . $row['timestamp']);
        }
        $logCount++;
    }
    error_log("get_history.php: Total logs fetched: " . count($logs));

    $stmt->close();
    $conn->close();

    echo json_encode(['logs' => $logs]);

} catch (Exception $e) {
    http_response_code(500);
    error_log("Error in get_history.php: " . $e->getMessage());
    echo json_encode(['error' => 'An error occurred: ' . $e->getMessage()]);
}

?>
