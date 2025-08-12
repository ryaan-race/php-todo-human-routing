<?php
require_once 'auth.php';
requireLogin();
header('Content-Type: application/json');

$task_id = (int)($_POST['task_id'] ?? 0);
$status = $_POST['status'] ?? '';

if (!$task_id || !in_array($status, ['pending', 'in_progress', 'done'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$stmt = $pdo->prepare("UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ?");
if ($stmt->execute([$status, $task_id])) {
    echo json_encode(['success' => true, 'message' => 'Task status updated']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update status']);
}
