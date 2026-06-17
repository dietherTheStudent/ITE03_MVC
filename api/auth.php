<?php
/**
 * TIPid — Authentication API
 * Handles: register, login, logout
 */

session_start(); // Start session early, before any output

require '../db.php';

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $action !== 'logout') {
    sendError('Method not allowed');
}

// Register new user
if ($action === 'register') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    
    // Validation
    if (!$name || !$email || !$password) {
        sendError('All fields are required.');
    }
    if (strlen($password) < 6) {
        sendError('Password must be at least 6 characters.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendError('Invalid email format.');
    }
    
    // Check if email already exists
    $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        sendError('Email already registered.');
    }
    
    // Hash password
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    
    // Insert user
    $stmt = $conn->prepare('INSERT INTO users (name, email, password_hash, monthly_income) VALUES (?, ?, ?, ?)');
    $monthlyIncome = 0;
    $stmt->bind_param('sssd', $name, $email, $passwordHash, $monthlyIncome);
    
    if (!$stmt->execute()) {
        sendError('Failed to register. Please try again.');
    }
    
    $userId = $conn->insert_id;
    
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_email'] = $email;
    
    sendSuccess([
        'user' => [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'monthlyIncome' => $monthlyIncome,
        ]
    ]);
}

// Login
elseif ($action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    
    if (!$email || !$password) {
        sendError('Email and password are required.');
    }
    
    // Get user
    $stmt = $conn->prepare('SELECT id, name, email, password_hash, monthly_income FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendError('No account found. Please register first.');
    }
    
    $user = $result->fetch_assoc();
    
    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        sendError('Incorrect password.');
    }
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    
    sendSuccess([
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'monthlyIncome' => (float)$user['monthly_income'],
        ]
    ]);
}

// Logout
elseif ($action === 'logout') {
    session_destroy();
    sendSuccess(['message' => 'Logged out']);
}

else {
    sendError('Unknown action');
}
?>
