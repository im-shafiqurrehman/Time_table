<?php
// Usage: php create_admin.php [name] [email] [password]
require_once __DIR__ . '/db.php';

$name = $argv[1] ?? 'Admin User';
$email = $argv[2] ?? 'admin@university.edu';
$password = $argv[3] ?? 'admin123';

$pdo = get_db();

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
$stmt->execute([':email' => $email]);
$found = $stmt->fetch(PDO::FETCH_ASSOC);

$hash = password_hash($password, PASSWORD_DEFAULT);
if ($found) {
    $upd = $pdo->prepare('UPDATE users SET name = :name, password = :password, role = :role WHERE id = :id');
    $upd->execute([
        ':name' => $name,
        ':password' => $hash,
        ':role' => 'admin',
        ':id' => $found['id'],
    ]);
    echo "Updated existing user '{$email}' to role 'admin' and set password.\n";
} else {
    $ins = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)');
    $ins->execute([
        ':name' => $name,
        ':email' => $email,
        ':password' => $hash,
        ':role' => 'admin',
    ]);
    echo "Created admin user '{$email}'.\n";
}

echo "Login at: http://localhost:8000/login.php (if server running)\n";
echo "Email: {$email}\n";
echo "Password: {$password}\n";
