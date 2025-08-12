<?php
require_once 'auth.php';
requireLogin();

$stmt = $pdo->query("SELECT tasks.*, users.username AS assigned_username
                     FROM tasks
                     LEFT JOIN users ON tasks.assigned_to = users.id
                     ORDER BY tasks.created_at DESC");

$tasks = $stmt->fetchAll();

if (!$tasks) {
    echo "<p>No tasks found.</p>";
    exit;
}
?>

<table class="table table-bordered table-hover">
    <thead class="table-light">
        <tr>
            <th>Title</th>
            <th>Description</th>
            <th>Type</th>
            <th>Status</th>
            <th>Assigned To</th>
            <th>Created At</th>
            <th>Update Status</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($tasks as $task): ?>
        <tr>
            <td><?=htmlspecialchars($task['title'])?></td>
            <td><?=htmlspecialchars($task['description'])?></td>
            <td><?=htmlspecialchars($task['type'])?></td>
            <td class="status-<?=htmlspecialchars($task['status'])?>">
                <?=htmlspecialchars(ucwords(str_replace('_', ' ', $task['status'])))?>
            </td>
            <td><?=htmlspecialchars($task['assigned_username'] ?? 'Unassigned')?></td>
            <td><?=htmlspecialchars($task['created_at'])?></td>
            <td>
                <select class="form-select status-select" data-taskid="<?= $task['id'] ?>" style="width: 140px;">
                    <option value="pending" <?= $task['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="in_progress" <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="done" <?= $task['status'] === 'done' ? 'selected' : '' ?>>Done</option>
                </select>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
