<?php
// config.php

$DB_HOST = 'localhost';
$DB_NAME = 'todo_routing';
$DB_USER = 'your_mysql_user';
$DB_PASS = 'your_mysql_password';

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}
?>
