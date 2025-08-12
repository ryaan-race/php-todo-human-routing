<?php
require_once 'auth.php';
requireLogin();
header('Content-Type: application/json');

// Validate input
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$type = $_POST['type'] ?? '';

if (!$title || !$type) {
    echo json_encode(['success' => false, 'message' => 'Title and type are required']);
    exit;
}

// Assign to best user
try {
    $assignedUser = assignTaskToBestUser($pdo, $type);

    $stmt = $pdo->prepare("INSERT INTO tasks (title, description, type, status, assigned_to) VALUES (?, ?, ?, 'pending', ?)");
    $stmt->execute([$title, $description, $type, $assignedUser['id']]);

    echo json_encode(['success' => true, 'message' => "Task assigned to: {$assignedUser['username']}"]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
