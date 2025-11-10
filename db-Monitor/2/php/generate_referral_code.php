<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'code' => null];

// Check if the user is logged in and is an admin
if (!isset($_SESSION['supervisor_id'])) {
    $response['message'] = 'Unauthorized: User not logged in.';
    echo json_encode($response);
    exit();
}

// Fetch user role from the database
$supervisor_id = $_SESSION['supervisor_id'];
$stmt = $conn->prepare("SELECT role FROM supervisors WHERE id = ?");
if ($stmt === false) {
    $response['message'] = 'Database error: ' . $conn->error;
    echo json_encode($response);
    exit();
}
$stmt->bind_param("s", $supervisor_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || $user['role'] !== 'admin') {
    $response['message'] = 'Forbidden: Only administrators can generate referral codes.';
    echo json_encode($response);
    exit();
}

// Generate a unique referral code
function generateUniqueCode($conn) {
    $code = '';
    do {
        // Generate a 10-character alphanumeric code
        $code = substr(str_shuffle(str_repeat('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ', 10)), 0, 10);
        $stmt = $conn->prepare("SELECT id FROM referral_codes WHERE code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $stmt->store_result();
        $is_unique = ($stmt->num_rows === 0);
        $stmt->close();
    } while (!$is_unique);
    return $code;
}

$new_code = generateUniqueCode($conn);

// Store the new code in the database
$stmt = $conn->prepare("INSERT INTO referral_codes (code) VALUES (?)");
if ($stmt === false) {
    $response['message'] = 'Database error: ' . $conn->error;
    echo json_encode($response);
    exit();
}
$stmt->bind_param("s", $new_code);

if ($stmt->execute()) {
    $response['success'] = true;
    $response['message'] = 'Referral code generated successfully.';
    $response['code'] = $new_code;
} else {
    $response['message'] = 'Failed to save referral code: ' . $stmt->error;
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>
