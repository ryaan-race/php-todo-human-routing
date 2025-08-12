<?php
require_once 'auth.php';
requireLogin();  // Protect page

// Helper: map task types to roles
function taskTypeToRole($type) {
    $map = [
        'bug' => 'developer',
        'feature' => 'developer',
        'maintenance' => 'tester',
        'support' => 'support'
    ];
    return $map[$type] ?? 'support';
}

// Assign task to best user according to task type
function assignTaskToBestUser($pdo, $taskType) {
    $requiredRole = taskTypeToRole($taskType);

    // Get users with role
    $stmt = $pdo->query("SELECT * FROM users");
    $users = $stmt->fetchAll();

    // Filter by role
    $usersWithRole = array_filter($users, function ($u) use ($requiredRole) {
        $roles = array_map('trim', explode(',', $u['roles']));
        return in_array($requiredRole, $roles);
    });

    if (!$usersWithRole) {
        throw new Exception("No users with role $requiredRole found.");
    }

    $availableUsers = [];
    foreach ($usersWithRole as $user) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status IN ('pending', 'in_progress')");
        $stmt->execute([$user['id']]);
        $count = (int)$stmt->fetchColumn();

        if ($count < $user['max_tasks']) {
            $availableUsers[] = ['user' => $user, 'count' => $count];
        }
    }

    if (!$availableUsers) {
        throw new Exception("All users with role $requiredRole are at max capacity.");
    }

    usort($availableUsers, fn($a, $b) => $a['count'] <=> $b['count']);
    return $availableUsers[0]['user'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>To-Do & Human Routing - Welcome <?=htmlspecialchars($_SESSION['username'])?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
      body { padding-top: 60px; }
      .status-pending { color: orange; font-weight: bold; }
      .status-in_progress { color: blue; font-weight: bold; }
      .status-done { color: green; font-weight: bold; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-light fixed-top shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="#">ToDo App</a>
    <div class="d-flex">
      <span class="me-3">Welcome, <?=htmlspecialchars($_SESSION['username'])?></span>
      <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container">
    <h1 class="mb-4">Create New Task</h1>
    <div id="message"></div>

    <form id="addTaskForm" class="mb-5">
        <div class="mb-3">
            <label for="title" class="form-label">Title *</label>
            <input type="text" class="form-control" id="title" name="title" required />
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" class="form-control" rows="3"></textarea>
        </div>
        <div class="mb-3">
            <label for="type" class="form-label">Task Type *</label>
            <select id="type" name="type" class="form-select" required>
                <option value="">-- Select Type --</option>
                <option value="bug">Bug</option>
                <option value="feature">Feature</option>
                <option value="maintenance">Maintenance</option>
                <option value="support">Support</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Add Task</button>
    </form>

    <h2>Task List</h2>
    <div id="taskList">Loading tasks...</div>
</div>

<script>
function loadTasks() {
    $.get('ajax_get_tasks.php', function(data) {
        $('#taskList').html(data);
    });
}

$(document).ready(function(){
    loadTasks();

    $('#addTaskForm').submit(function(e){
        e.preventDefault();
        $.post('ajax_create_task.php', $(this).serialize(), function(response){
            if(response.success) {
                $('#message').html('<div class="alert alert-success">' + response.message + '</div>');
                $('#addTaskForm')[0].reset();
                loadTasks();
            } else {
                $('#message').html('<div class="alert alert-danger">' + response.message + '</div>');
            }
        }, 'json');
    });

    // Delegate change event for dynamically loaded status select elements
    $('#taskList').on('change', '.status-select', function(){
        const taskId = $(this).data('taskid');
        const status = $(this).val();
        $.post('ajax_update_status.php', { task_id: taskId, status: status }, function(response){
            if(response.success) {
                $('#message').html('<div class="alert alert-success">' + response.message + '</div>');
                loadTasks();
            } else {
                $('#message').html('<div class="alert alert-danger">' + response.message + '</div>');
            }
        }, 'json');
    });
});
</script>
</body>
</html>
