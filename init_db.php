<?php
// Run this once to initialize the database and create an admin user
require_once __DIR__ . '/db.php';

$pdo = get_db();
$sql = file_get_contents(__DIR__ . '/init_schema.sql');
if ($sql) {
    $pdo->exec($sql);
}

// create default admin if not exists
$stmt = $pdo->prepare('SELECT id FROM users WHERE username = :u');
$stmt->execute([':u' => 'admin']);
if (!$stmt->fetch()) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $ins = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (:u, :p, :r)');
    $ins->execute([':u'=>'admin', ':p'=>$hash, ':r'=>'admin']);
    echo "Created default admin (username: admin, password: admin123)\n";
} else {
    echo "Admin user already exists.\n";
}
