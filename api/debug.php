<?php
/**
 * TIPid — Debug Test Endpoint
 * Test login functionality and session handling
 * Access via: http://localhost/TIPid/api/debug.php?action=test
 */

session_start();
require '../db.php';

$action = $_GET['action'] ?? '';

if ($action === 'test') {
    $response = [
        'ok' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'database' => [
            'host' => 'localhost',
            'database' => 'tipid',
            'status' => $conn->ping() ? 'Connected' : 'Failed'
        ],
        'session' => [
            'id' => session_id(),
            'active' => isset($_SESSION['user_id']) ? 'Yes' : 'No',
            'user_id' => $_SESSION['user_id'] ?? null,
        ],
        'tables' => [],
    ];
    
    // Check tables
    $tables = ['users', 'categories', 'expenses'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        $response['tables'][$table] = $result && $result->num_rows > 0 ? 'Exists' : 'Missing';
    }
    
    // Count records
    if ($response['tables']['users'] === 'Exists') {
        $result = $conn->query("SELECT COUNT(*) as count FROM users");
        $row = $result->fetch_assoc();
        $response['user_count'] = $row['count'];
    }
    
    header('Content-Type: application/json');
    echo json_encode($response, JSON_PRETTY_PRINT);
    exit;
}

elseif ($action === 'test-register') {
    $testEmail = 'test' . time() . '@test.com';
    $testPassword = 'test123456';
    $testName = 'Test User';
    
    $passwordHash = password_hash($testPassword, PASSWORD_BCRYPT);
    
    $stmt = $conn->prepare('INSERT INTO users (name, email, password_hash, monthly_income) VALUES (?, ?, ?, ?)');
    $monthlyIncome = 5000;
    $stmt->bind_param('sssd', $testName, $testEmail, $passwordHash, $monthlyIncome);
    
    if ($stmt->execute()) {
        $_SESSION['user_id'] = $conn->insert_id;
        $_SESSION['user_email'] = $testEmail;
        
        $response = [
            'ok' => true,
            'message' => 'Test user created',
            'email' => $testEmail,
            'password' => $testPassword,
            'user_id' => $conn->insert_id,
            'session_id' => session_id(),
        ];
    } else {
        $response = [
            'ok' => false,
            'error' => 'Failed to create test user: ' . $stmt->error,
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($response, JSON_PRETTY_PRINT);
    exit;
}

else {
    $response = [
        'ok' => false,
        'error' => 'Unknown action. Use: ?action=test or ?action=test-register',
    ];
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>
