<?php
// auth.php
session_start();
require_once 'config.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function registerUser($pdo, $username, $email, $password, $roles = 'support', $max_tasks = 5) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        return "User or email already exists";
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, roles, max_tasks) VALUES (?, ?, ?, ?, ?)");
    if ($stmt->execute([$username, $email, $hash, $roles, $max_tasks])) {
        return true;
    }
    return "Registration failed";
}

function loginUser($pdo, $email, $password) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['roles'] = $user['roles'];
        return true;
    }
    return false;
}

function logoutUser() {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>
