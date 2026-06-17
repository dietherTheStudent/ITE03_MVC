<?php
/**
 * TIPid — Database Connection
 * Establishes connection to MySQL database
 */

// Database credentials
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'tipid';

// Create connection
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Check connection
if ($conn->connect_error) {
    die(json_encode(['ok' => false, 'error' => 'Database connection failed: ' . $conn->connect_error]));
}

// Set charset to utf8mb4
$conn->set_charset('utf8mb4');

// Helper function to send JSON response
function sendJSON($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Helper function to send error
function sendError($message) {
    sendJSON(['ok' => false, 'error' => $message]);
}

// Helper function to send success
function sendSuccess($data = []) {
    sendJSON(array_merge(['ok' => true], $data));
}
?>
