<?php
/**
 * TIPid — Categories API
 * Handles: list, add, update, delete categories
 */

require '../db.php';
session_start();

// Check authentication
if (!isset($_SESSION['user_id'])) {
    sendError('Not authenticated');
}

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

// Get all categories for user
if ($action === 'getAll') {
    $stmt = $conn->prepare('SELECT id, user_id, name, icon, budget_limit FROM categories WHERE user_id = ? ORDER BY name');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $categories[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'icon' => $row['icon'],
            'budgetLimit' => $row['budget_limit'] ? (float)$row['budget_limit'] : null,
        ];
    }
    
    sendSuccess(['categories' => $categories]);
}

// Add category
elseif ($action === 'add') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $name = trim($data['name'] ?? '');
    $icon = $data['icon'] ?? '📦';
    $budgetLimit = isset($data['budgetLimit']) && $data['budgetLimit'] ? (float)$data['budgetLimit'] : null;
    
    if (!$name) {
        sendError('Category name is required.');
    }
    
    $stmt = $conn->prepare('INSERT INTO categories (user_id, name, icon, budget_limit) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('issd', $userId, $name, $icon, $budgetLimit);
    
    if (!$stmt->execute()) {
        sendError('Failed to add category.');
    }
    
    $categoryId = $conn->insert_id;
    
    sendSuccess([
        'category' => [
            'id' => $categoryId,
            'name' => $name,
            'icon' => $icon,
            'budgetLimit' => $budgetLimit,
        ]
    ]);
}

// Update category
elseif ($action === 'update') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $categoryId = (int)($data['id'] ?? 0);
    $name = trim($data['name'] ?? '');
    $icon = $data['icon'] ?? '📦';
    $budgetLimit = isset($data['budgetLimit']) && $data['budgetLimit'] ? (float)$data['budgetLimit'] : null;
    
    if (!$categoryId || !$name) {
        sendError('Category ID and name are required.');
    }
    
    // Verify ownership
    $stmt = $conn->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $categoryId, $userId);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendError('Category not found.');
    }
    
    $stmt = $conn->prepare('UPDATE categories SET name = ?, icon = ?, budget_limit = ? WHERE id = ?');
    $stmt->bind_param('ssdi', $name, $icon, $budgetLimit, $categoryId);
    
    if (!$stmt->execute()) {
        sendError('Failed to update category.');
    }
    
    sendSuccess(['message' => 'Category updated']);
}

// Delete category
elseif ($action === 'delete') {
    $data = json_decode(file_get_contents('php://input'), true);
    $categoryId = (int)($data['id'] ?? 0);
    
    if (!$categoryId) {
        sendError('Category ID is required.');
    }
    
    // Verify ownership
    $stmt = $conn->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $categoryId, $userId);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendError('Category not found.');
    }
    
    // Delete related expenses
    $stmt = $conn->prepare('DELETE FROM expenses WHERE category_id = ?');
    $stmt->bind_param('i', $categoryId);
    $stmt->execute();
    
    // Delete category
    $stmt = $conn->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->bind_param('i', $categoryId);
    
    if (!$stmt->execute()) {
        sendError('Failed to delete category.');
    }
    
    sendSuccess(['message' => 'Category deleted']);
}

else {
    sendError('Unknown action');
}
?>
