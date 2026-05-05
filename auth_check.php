<?php

require_once __DIR__ . '/auth.php';
start_secure_session();

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
