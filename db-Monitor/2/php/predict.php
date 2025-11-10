<?php
header('Content-Type: application/json');

// Define the path to the JSON file relative to the current script
$json_path = __DIR__ . '/../python/predictions.json';

// Check if the file exists
if (!file_exists($json_path)) {
    http_response_code(404);
    echo json_encode(['error' => 'Predictions file not found.']);
    exit;
}

// Read the file content
$json_content = file_get_contents($json_path);
if ($json_content === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to read predictions file.']);
    exit;
}

// Decode the JSON
$predictions = json_decode($json_content, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to parse predictions JSON: ' . json_last_error_msg()]);
    exit;
}

// Get the server ID from the request
$server_id = isset($_GET['server']) ? $_GET['server'] : null;

if ($server_id === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Server ID not provided.']);
    exit;
}

// Check if predictions for the requested server exist
if (!isset($predictions[$server_id])) {
    http_response_code(404);
    echo json_encode(['error' => 'Predictions for the specified server not found.']);
    exit;
}

// Output the predictions for the specific server
echo json_encode($predictions[$server_id]);
?>
