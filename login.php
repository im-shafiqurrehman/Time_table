<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
start_secure_session();

if (!empty($_SESSION['user'])) {
  header('Location: dashboard.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
      $mode = $_POST['mode'] ?? 'admin';
      $expectedRole = $mode === 'user' ? 'viewer' : 'admin';

        $pdo = get_db();
      $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = :email AND role = :role LIMIT 1');
      $stmt->execute([
        ':email' => $email,
        ':role' => $expectedRole,
      ]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            header('Location: dashboard.php');
            exit;
        }

        $error = 'Invalid email or password';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
  <main class="auth-shell">
    <section class="auth-card">
      <div style="display:flex;align-items:center;gap:14px;margin-bottom:18px;">
        <img class="brand-logo" src="image-1777830526700.png" alt="University of Education logo">
        <div>
          <p class="eyebrow" style="margin-bottom:6px;">University of Education</p>
          <h1 style="margin:0;">Admin Login</h1>
        </div>
      </div>
      <p class="eyebrow">University Timetable Management</p>
      <p class="auth-subtitle">Sign in as an admin to manage data or as a user to view the timetable only.</p>

      <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" class="auth-form">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label>
          <span>Login As</span>
          <select name="mode" required>
            <option value="admin">Admin</option>
            <option value="user">User</option>
          </select>
        </label>
        <label>
          <span>Email</span>
          <input type="email" name="email" placeholder="admin@university.edu or viewer@university.edu" required>
        </label>
        <label>
          <span>Password</span>
          <input type="password" name="password" placeholder="Password" required>
        </label>
        <button type="submit" class="btn btn-primary">Login</button>
      </form>
    </section>
  </main>
</body>
</html>
