<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
start_secure_session();

$pdo = get_db();
$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'creator'");
$hasCreator = ($stmt->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0) > 0;

if ($hasCreator) {
    $message = 'A creator account already exists. Ask an admin to manage users.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$hasCreator) {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $error = 'Fill required fields.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (:u, :p, :r)');
            try {
                $ins->execute([':u'=>$username, ':p'=>$hash, ':r'=>'creator']);
                $message = 'Creator account created. Please login.';
                $hasCreator = true;
            } catch (Exception $e) {
                $error = 'Could not create user: ' . $e->getMessage();
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Create Creator</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="page-shell">
  <section class="timetable-panel">
    <h2>Create Creator Account</h2>
    <?php if (!empty($message)): ?><p style="color:green"><?=htmlspecialchars($message)?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p style="color:crimson"><?=htmlspecialchars($error)?></p><?php endif; ?>

    <?php if (!$hasCreator): ?>
    <form method="post" class="form-grid">
      <input type="hidden" name="csrf" value="<?=htmlspecialchars(csrf_token())?>">
      <input name="username" placeholder="Username" required>
      <input name="password" type="password" placeholder="Password" required>
      <button type="submit">Create Creator</button>
    </form>
    <?php else: ?>
      <p><a href="login.php">Go to login</a></p>
    <?php endif; ?>
  </section>
</main>
</body>
</html>
