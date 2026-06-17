<?php
/**
 * TIPid — Expenses API
 * Handles: list, add, update, delete expenses
 */

require '../db.php';
session_start();

// Check authentication
if (!isset($_SESSION['user_id'])) {
    sendError('Not authenticated');
}

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

// Get all expenses for user
if ($action === 'getAll') {
    $stmt = $conn->prepare('
        SELECT e.id, e.user_id, e.category_id, e.amount, e.note, e.date, c.name as category_name, c.icon
        FROM expenses e
        JOIN categories c ON e.category_id = c.id
        WHERE e.user_id = ?
        ORDER BY e.date DESC
    ');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $expenses = [];
    while ($row = $result->fetch_assoc()) {
        $expenses[] = [
            'id' => (int)$row['id'],
            'categoryId' => (int)$row['category_id'],
            'categoryName' => $row['category_name'],
            'icon' => $row['icon'],
            'amount' => (float)$row['amount'],
            'note' => $row['note'],
            'date' => $row['date'],
        ];
    }
    
    sendSuccess(['expenses' => $expenses]);
}

// Add expense
elseif ($action === 'add') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $categoryId = (int)($data['categoryId'] ?? 0);
    $amount = (float)($data['amount'] ?? 0);
    $note = trim($data['note'] ?? '');
    $date = $data['date'] ?? date('Y-m-d');
    
    if (!$categoryId || !$amount) {
        sendError('Category and amount are required.');
    }
    
    if ($amount <= 0) {
        sendError('Amount must be greater than 0.');
    }
    
    // Verify category belongs to user
    $stmt = $conn->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $categoryId, $userId);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendError('Category not found.');
    }
    
    $stmt = $conn->prepare('INSERT INTO expenses (user_id, category_id, amount, note, date) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('iidss', $userId, $categoryId, $amount, $note, $date);
    
    if (!$stmt->execute()) {
        sendError('Failed to add expense.');
    }
    
    $expenseId = $conn->insert_id;
    
    sendSuccess([
        'expense' => [
            'id' => $expenseId,
            'categoryId' => $categoryId,
            'amount' => $amount,
            'note' => $note,
            'date' => $date,
        ]
    ]);
}

// Update expense
elseif ($action === 'update') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $expenseId = (int)($data['id'] ?? 0);
    $categoryId = (int)($data['categoryId'] ?? 0);
    $amount = (float)($data['amount'] ?? 0);
    $note = trim($data['note'] ?? '');
    $date = $data['date'] ?? date('Y-m-d');
    
    if (!$expenseId || !$categoryId || !$amount) {
        sendError('Expense ID, category, and amount are required.');
    }
    
    // Verify expense belongs to user
    $stmt = $conn->prepare('SELECT id FROM expenses WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $expenseId, $userId);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendError('Expense not found.');
    }
    
    // Verify category belongs to user
    $stmt = $conn->prepare('SELECT id FROM categories WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $categoryId, $userId);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendError('Category not found.');
    }
    
    $stmt = $conn->prepare('UPDATE expenses SET category_id = ?, amount = ?, note = ?, date = ? WHERE id = ?');
    $stmt->bind_param('idssi', $categoryId, $amount, $note, $date, $expenseId);
    
    if (!$stmt->execute()) {
        sendError('Failed to update expense.');
    }
    
    sendSuccess(['message' => 'Expense updated']);
}

// Delete expense
elseif ($action === 'delete') {
    $data = json_decode(file_get_contents('php://input'), true);
    $expenseId = (int)($data['id'] ?? 0);
    
    if (!$expenseId) {
        sendError('Expense ID is required.');
    }
    
    // Verify expense belongs to user
    $stmt = $conn->prepare('SELECT id FROM expenses WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $expenseId, $userId);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendError('Expense not found.');
    }
    
    $stmt = $conn->prepare('DELETE FROM expenses WHERE id = ?');
    $stmt->bind_param('i', $expenseId);
    
    if (!$stmt->execute()) {
        sendError('Failed to delete expense.');
    }
    
    sendSuccess(['message' => 'Expense deleted']);
}

else {
    sendError('Unknown action');
}
?>
