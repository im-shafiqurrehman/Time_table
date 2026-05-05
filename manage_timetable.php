<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
start_secure_session();
require_admin();
$pdo = get_db();

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf($_POST['csrf'] ?? '')) {
  die('Invalid request (CSRF).');
}
if ($action === 'add') {
    $stmt = $pdo->prepare('INSERT INTO timetable (course, day, start, end, room) VALUES (:c, :d, :s, :e, :r)');
    $stmt->execute([':c'=>$_POST['course'], ':d'=>$_POST['day'], ':s'=>$_POST['start'], ':e'=>$_POST['end'], ':r'=>$_POST['room']]);
    header('Location: admin_dashboard.php');
    exit;
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM timetable WHERE id = :id');
    $stmt->execute([':id'=>$id]);
    header('Location: admin_dashboard.php');
    exit;
}

if ($action === 'edit') {
    $id = (int)($_POST['id'] ?? 0);
    // show edit form
    $stmt = $pdo->prepare('SELECT * FROM timetable WHERE id = :id');
    $stmt->execute([':id'=>$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        header('Location: admin_dashboard.php');
        exit;
    }
    ?>
    <!doctype html>
    <html>
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width,initial-scale=1">
      <title>Edit Class</title>
      <link rel="stylesheet" href="style.css">
    </head>
    <body>
    <main class="page-shell">
      <section class="timetable-panel">
        <h3>Edit Class</h3>
            <form method="post" action="manage_timetable.php" class="form-grid">
              <input type="hidden" name="csrf" value="<?=htmlspecialchars(csrf_token())?>">
              <input name="course" value="<?=htmlspecialchars($row['course'])?>" required>
          <select name="day" required>
            <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
              <option <?=($row['day']===$d)?'selected':''?>><?=$d?></option>
            <?php endforeach; ?>
          </select>
          <input name="start" type="time" value="<?=htmlspecialchars($row['start'])?>" required>
          <input name="end" type="time" value="<?=htmlspecialchars($row['end'])?>" required>
          <input name="room" value="<?=htmlspecialchars($row['room'])?>" required>
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= $row['id'] ?>">
          <button type="submit">Save changes</button>
        </form>
        <p><a href="admin_dashboard.php">Back</a></p>
      </section>
    </main>
    </body>
    </html>
    <?php
    exit;
}

if ($action === 'update') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('UPDATE timetable SET course = :c, day = :d, start = :s, end = :e, room = :r WHERE id = :id');
    $stmt->execute([':c'=>$_POST['course'], ':d'=>$_POST['day'], ':s'=>$_POST['start'], ':e'=>$_POST['end'], ':r'=>$_POST['room'], ':id'=>$id]);
    header('Location: admin_dashboard.php');
    exit;
}

header('Location: admin_dashboard.php');
exit;
