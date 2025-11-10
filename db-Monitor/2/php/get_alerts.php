<?php
header('Content-Type: application/json');

require_once 'db.php';

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

try {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
    $server_id = isset($_GET['server_id']) ? $_GET['server_id'] : null;
    $is_handled = isset($_GET['is_handled']) ? $_GET['is_handled'] : 'all'; // 'true', 'false', 'all'

    $sql = "SELECT id, server_id, sensor_name, value, severity, timestamp, is_handled, handled_by, handled_at FROM alerts";
    $params = [];
    $types = "";
    $where_clauses = [];

    if ($server_id) {
        $where_clauses[] = "server_id = ?";
        $params[] = $server_id;
        $types .= "s";
    }

    if ($is_handled !== 'all') {
        $where_clauses[] = "is_handled = ?";
        $params[] = ($is_handled === 'false' ? 0 : 1); // 'false' for unhandled, anything else (including 'true') for handled
        $types .= "i";
    }

    if (!empty($where_clauses)) {
        $sql .= " WHERE " . implode(" AND ", $where_clauses);
    }

    $sql .= " ORDER BY timestamp DESC";

    if ($limit > 0) {
        $sql .= " LIMIT ?";
        $params[] = $limit;
        $types .= "i";
    }

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        throw new Exception('Failed to prepare statement: ' . $conn->error);
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $alerts = [];
    while ($row = $result->fetch_assoc()) {
        $alerts[] = [
            'id' => $row['id'],
            'server_id' => $row['server_id'],
            'timestamp' => $row['timestamp'],
            'sensor' => $row['sensor_name'],
            'value' => $row['value'],
            'severity' => $row['severity'],
            'is_handled' => (bool)$row['is_handled'],
            'handled_by' => $row['handled_by'],
            'handled_at' => $row['handled_at']
        ];
    }

    $stmt->close();
    $conn->close();

    echo json_encode(['alerts' => $alerts]);

} catch (Exception $e) {
    http_response_code(500);
    error_log("Error in get_alerts.php: " . $e->getMessage());
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
    if (isset($conn) && $conn->ping()) {
        $conn->close();
    }
}
?>
