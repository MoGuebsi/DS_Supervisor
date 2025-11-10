<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION['supervisor_name'])) {
    $response['message'] = 'Unauthorized access.';
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Use $_POST for application/x-www-form-urlencoded
    $alertId = $_POST['alert_id'] ?? null;
    $supervisorName = $_SESSION['supervisor_name'] ?? null; // Get supervisor name from session

    // Assume it's always marking as handled when this script is called via the button
    $isHandled = true; 

    if ($alertId === null || $supervisorName === null) {
        $response['message'] = 'Missing alert_id or supervisor_name parameter.';
        echo json_encode($response);
        exit();
    }

    // Sanitize input
    $alertId = $conn->real_escape_string($alertId);
    $supervisorName = $conn->real_escape_string($supervisorName);

    // Mark as handled
    $stmt = $conn->prepare("UPDATE alerts SET is_handled = TRUE, handled_by = ?, handled_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $supervisorName, $alertId);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Alert status updated successfully.';
    } else {
        $response['message'] = 'Error updating alert status: ' . $stmt->error;
    }

    $stmt->close();
} else {
    $response['message'] = 'Invalid request method.';
}

$conn->close();
echo json_encode($response);
?>
