<?php
require_once __DIR__ . '/db.php';

function start_secure_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
        }
    }
}

function csrf_token() {
    start_secure_session();
    return $_SESSION['csrf_token'];
}

function verify_csrf($token) {
    start_secure_session();
    return hash_equals($_SESSION['csrf_token'] ?? '', (string)$token);
}

function current_user() {
    start_secure_session();
    return $_SESSION['user'] ?? null;
}

function require_role(array $roles) {
    start_secure_session();
    $u = $_SESSION['user'] ?? null;
    if (!$u || !in_array($u['role'] ?? '', $roles, true)) {
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    require_role(['admin']);
}
