<?php
/**
 * TIPid — User API
 * Handles: get profile, update profile, change password
 */

require '../db.php';
session_start();

// Check authentication
if (!isset($_SESSION['user_id'])) {
    sendError('Not authenticated');
}

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

// Get current user
if ($action === 'getCurrent') {
    $stmt = $conn->prepare('SELECT id, name, email, monthly_income FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendError('User not found.');
    }
    
    $user = $result->fetch_assoc();
    
    sendSuccess([
        'user' => [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'monthlyIncome' => (float)$user['monthly_income'],
        ]
    ]);
}

// Update profile
elseif ($action === 'updateProfile') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $hasName = array_key_exists('name', $data);
    $hasIncome = array_key_exists('monthlyIncome', $data);
    
    if (!$hasName && !$hasIncome) {
        sendError('No profile fields provided.');
    }
    
    $name = $hasName ? trim($data['name']) : null;
    $monthlyIncome = $hasIncome ? (float)$data['monthlyIncome'] : null;
    
    if ($hasName && $name === '') {
        sendError('Name is required.');
    }
    
    if ($hasIncome && $monthlyIncome < 0) {
        sendError('Monthly income cannot be negative.');
    }
    
    if ($hasName && $hasIncome) {
        $stmt = $conn->prepare('UPDATE users SET name = ?, monthly_income = ? WHERE id = ?');
        $stmt->bind_param('sdi', $name, $monthlyIncome, $userId);
    } elseif ($hasIncome) {
        $stmt = $conn->prepare('UPDATE users SET monthly_income = ? WHERE id = ?');
        $stmt->bind_param('di', $monthlyIncome, $userId);
    } else {
        $stmt = $conn->prepare('UPDATE users SET name = ? WHERE id = ?');
        $stmt->bind_param('si', $name, $userId);
    }
    
    if (!$stmt->execute()) {
        sendError('Failed to update profile.');
    }
    
    sendSuccess(['message' => 'Profile updated']);
}

// Change password
elseif ($action === 'changePassword') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $currentPassword = $data['currentPassword'] ?? '';
    $newPassword = $data['newPassword'] ?? '';
    $confirmPassword = $data['confirmPassword'] ?? '';
    
    if (!$currentPassword || !$newPassword || !$confirmPassword) {
        sendError('All password fields are required.');
    }
    
    if (strlen($newPassword) < 6) {
        sendError('New password must be at least 6 characters.');
    }
    
    if ($newPassword !== $confirmPassword) {
        sendError('New passwords do not match.');
    }
    
    // Get current password hash
    $stmt = $conn->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendError('User not found.');
    }
    
    $user = $result->fetch_assoc();
    
    // Verify current password
    if (!password_verify($currentPassword, $user['password_hash'])) {
        sendError('Current password is incorrect.');
    }
    
    // Hash new password
    $newPasswordHash = password_hash($newPassword, PASSWORD_BCRYPT);
    
    // Update password
    $stmt = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $stmt->bind_param('si', $newPasswordHash, $userId);
    
    if (!$stmt->execute()) {
        sendError('Failed to change password.');
    }
    
    sendSuccess(['message' => 'Password changed successfully']);
}

// Delete account
elseif ($action === 'deleteAccount') {
    // Delete all expenses
    $stmt = $conn->prepare('DELETE FROM expenses WHERE user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    
    // Delete all categories
    $stmt = $conn->prepare('DELETE FROM categories WHERE user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    
    // Delete user
    $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    
    if (!$stmt->execute()) {
        sendError('Failed to delete account.');
    }
    
    // Destroy session
    session_destroy();
    
    sendSuccess(['message' => 'Account deleted']);
}

else {
    sendError('Unknown action');
}
?>
