<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php-error.log'); // Log errors to a file in the same directory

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
    $server_id = isset($_GET['server_id']) ? $_GET['server_id'] : null;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 20; // Show 20 lines per page
    $offset = ($page - 1) * $limit;

    // Sensor value filters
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

    $thresholds = [
        'Temperature' => ['warning' => 24, 'critical' => 26],
        'Airflow' => ['warning' => 150, 'critical' => 100],
        'PowerDrawal' => ['warning' => 500, 'critical' => 600],
        'Humidity' => ['warning' => ['val1' => 40, 'val2' => 60], 'critical' => ['val1' => 35, 'val2' => 65]],
        'Gas' => ['warning' => 15, 'critical' => 25],
        'Vibration' => ['warning' => 20, 'critical' => 25],
    ];

    // Base SQL query with severity calculation
    $sql = "SELECT s.*,
        CASE
            WHEN s.Temperature >= {$thresholds['Temperature']['critical']} OR s.Airflow <= {$thresholds['Airflow']['critical']} OR s.PowerDrawal >= {$thresholds['PowerDrawal']['critical']} OR s.Humidity <= {$thresholds['Humidity']['critical']['val1']} OR s.Humidity >= {$thresholds['Humidity']['critical']['val2']} OR s.Gas >= {$thresholds['Gas']['critical']} OR s.Vibration >= {$thresholds['Vibration']['critical']} THEN 'critical'
            WHEN s.Temperature >= {$thresholds['Temperature']['warning']} OR s.Airflow <= {$thresholds['Airflow']['warning']} OR s.PowerDrawal >= {$thresholds['PowerDrawal']['warning']} OR s.Humidity <= {$thresholds['Humidity']['warning']['val1']} OR s.Humidity >= {$thresholds['Humidity']['warning']['val2']} OR s.Gas >= {$thresholds['Gas']['warning']} OR s.Vibration >= {$thresholds['Vibration']['warning']} THEN 'warning'
            ELSE 'normal'
        END AS severity
        FROM sensor_data s";

    $conditions = [];
    $params = [];
    $types = '';

    if ($server_id) {
        $conditions[] = "s.server_id = ?";
        $params[] = $server_id;
        $types .= 's';
    }

    if ($startDate && $endDate) {
        $conditions[] = "s.timestamp BETWEEN ? AND ?";
        $params[] = $startDate . ' 00:00:00';
        $params[] = $endDate . ' 23:59:59';
        $types .= 'ss';
    } elseif ($startDate) {
        $conditions[] = "s.timestamp >= ?";
        $params[] = $startDate . ' 00:00:00';
        $types .= 's';
    } elseif ($endDate) {
        $conditions[] = "s.timestamp <= ?";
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

    // Build the final query
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    // Add status filter using a HAVING clause on the calculated severity
    if ($statusFilter && in_array($statusFilter, ['normal', 'warning', 'critical'])) {
        $sql .= " HAVING severity = ?";
        $params[] = $statusFilter;
        $types .= 's';
    }

    $sql .= " ORDER BY s.timestamp DESC";

    // First, get the total count of records matching the filters
    $countSql = "SELECT COUNT(*) FROM sensor_data s";
    if (!empty($conditions)) {
        $countSql .= " WHERE " . implode(" AND ", $conditions);
    }
    if ($statusFilter && in_array($statusFilter, ['normal', 'warning', 'critical'])) {
        // Re-add severity calculation for count query if status filter is present
        $countSql = "SELECT COUNT(*) FROM (
            SELECT s.*,
            CASE
                WHEN s.Temperature >= {$thresholds['Temperature']['critical']} OR s.Airflow <= {$thresholds['Airflow']['critical']} OR s.PowerDrawal >= {$thresholds['PowerDrawal']['critical']} OR s.Humidity <= {$thresholds['Humidity']['critical']['val1']} OR s.Humidity >= {$thresholds['Humidity']['critical']['val2']} OR s.Gas >= {$thresholds['Gas']['critical']} OR s.Vibration >= {$thresholds['Vibration']['critical']} THEN 'critical'
                WHEN s.Temperature >= {$thresholds['Temperature']['warning']} OR s.Airflow <= {$thresholds['Airflow']['warning']} OR s.PowerDrawal >= {$thresholds['PowerDrawal']['warning']} OR s.Humidity <= {$thresholds['Humidity']['warning']['val1']} OR s.Humidity >= {$thresholds['Humidity']['warning']['val2']} OR s.Gas >= {$thresholds['Gas']['warning']} OR s.Vibration >= {$thresholds['Vibration']['warning']} THEN 'warning'
                ELSE 'normal'
            END AS severity
            FROM sensor_data s
            " . (!empty($conditions) ? " WHERE " . implode(" AND ", $conditions) : "") . "
        ) AS subquery WHERE severity = ?";
    }

    $countStmt = $conn->prepare($countSql);
    if ($types) {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $totalRecords = $countResult->fetch_row()[0];
    $countStmt->close();

    $totalPages = ceil($totalRecords / $limit);

    // Add LIMIT and OFFSET for pagination
    $sql .= " LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii'; // 'i' for integer (limit and offset)

    $stmt = $conn->prepare($sql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $alertDetails = [];
        $alertingSensors = [];

        // This part is now for display purposes only, as filtering is done in SQL
        // Temperature
        if ($row['Temperature'] >= $thresholds['Temperature']['critical']) {
            $alertingSensors[] = "Temperature";
            $alertDetails[] = "Temp: " . $row['Temperature'] . " (Critical)";
        } elseif ($row['Temperature'] >= $thresholds['Temperature']['warning']) {
            $alertingSensors[] = "Temperature";
            $alertDetails[] = "Temp: " . $row['Temperature'] . " (Warning)";
        }
        // Airflow
        if ($row['Airflow'] <= $thresholds['Airflow']['critical']) {
            $alertingSensors[] = "Airflow";
            $alertDetails[] = "Airflow: " . $row['Airflow'] . " (Critical)";
        } elseif ($row['Airflow'] <= $thresholds['Airflow']['warning']) {
            $alertingSensors[] = "Airflow";
            $alertDetails[] = "Airflow: " . $row['Airflow'] . " (Warning)";
        }
        // PowerDrawal
        if ($row['PowerDrawal'] >= $thresholds['PowerDrawal']['critical']) {
            $alertingSensors[] = "PowerDrawal";
            $alertDetails[] = "Power: " . $row['PowerDrawal'] . " (Critical)";
        } elseif ($row['PowerDrawal'] >= $thresholds['PowerDrawal']['warning']) {
            $alertingSensors[] = "PowerDrawal";
            $alertDetails[] = "Power: " . $row['PowerDrawal'] . " (Warning)";
        }
        // Humidity
        if ($row['Humidity'] <= $thresholds['Humidity']['critical']['val1'] || $row['Humidity'] >= $thresholds['Humidity']['critical']['val2']) {
            $alertingSensors[] = "Humidity";
            $alertDetails[] = "Humidity: " . $row['Humidity'] . " (Critical)";
        } elseif ($row['Humidity'] <= $thresholds['Humidity']['warning']['val1'] || $row['Humidity'] >= $thresholds['Humidity']['warning']['val2']) {
            $alertingSensors[] = "Humidity";
            $alertDetails[] = "Humidity: " . $row['Humidity'] . " (Warning)";
        }
        // Gas
        if ($row['Gas'] >= $thresholds['Gas']['critical']) {
            $alertingSensors[] = "Gas";
            $alertDetails[] = "Gas: " . $row['Gas'] . " (Critical)";
        } elseif ($row['Gas'] >= $thresholds['Gas']['warning']) {
            $alertingSensors[] = "Gas";
            $alertDetails[] = "Gas: " . $row['Gas'] . " (Warning)";
        }
        // Vibration
        if ($row['Vibration'] >= $thresholds['Vibration']['critical']) {
            $alertingSensors[] = "Vibration";
            $alertDetails[] = "Vibration: " . $row['Vibration'] . " (Critical)";
        } elseif ($row['Vibration'] >= $thresholds['Vibration']['warning']) {
            $alertingSensors[] = "Vibration";
            $alertDetails[] = "Vibration: " . $row['Vibration'] . " (Warning)";
        }

        $logs[] = [
            'id' => $row['id'],
            'server_id' => $row['server_id'],
            'timestamp' => $row['timestamp'],
            'Temperature' => $row['Temperature'],
            'Airflow' => $row['Airflow'],
            'Vibration' => $row['Vibration'],
            'Gas' => $row['Gas'],
            'PowerDrawal' => $row['PowerDrawal'],
            'Humidity' => $row['Humidity'],
            'severity' => $row['severity'], // Use severity from SQL
            'alert_details' => implode("; ", $alertDetails),
            'alerting_sensors' => implode(", ", $alertingSensors),
        ];
    }

    $stmt->close();
    $conn->close();

    echo json_encode([
        'logs' => $logs,
        'total_records' => $totalRecords,
        'total_pages' => $totalPages,
        'current_page' => $page
    ]);

} catch (Exception $e) {
    http_response_code(500);
    error_log("Error in get_logs.php: " . $e->getMessage());
    echo json_encode(['error' => 'An error occurred: ' . $e->getMessage()]);
}

?>
