<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
start_secure_session();
require_admin();
$pdo = get_db();
$stmt = $pdo->query('SELECT * FROM timetable ORDER BY CASE day WHEN "Mon" THEN 1 WHEN "Tue" THEN 2 WHEN "Wed" THEN 3 WHEN "Thu" THEN 4 WHEN "Fri" THEN 5 WHEN "Sat" THEN 6 ELSE 7 END, start');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .admin-actions { display:flex; gap:8px; }
    .admin-actions form { margin:0; }
  </style>
</head>
<body>
<main class="page-shell">
  <section class="hero-panel">
    <div class="brand-row">
      <div class="brand-copy">
        <p class="eyebrow">Admin</p>
        <h1>Timetable Management</h1>
      </div>
      <div style="margin-left:auto"><a href="logout.php">Logout</a></div>
    </div>
  </section>

  <section class="timetable-panel">
    <div class="panel-header">
      <h3>Manage Timetable</h3>
      <p>Add, edit or remove classes below.</p>
    </div>

    <form method="post" action="manage_timetable.php" class="form-grid">
      <input type="hidden" name="csrf" value="<?=htmlspecialchars(csrf_token())?>">
      <input name="course" placeholder="Course name" required>
      <select name="day" required>
        <option value="">Day</option>
        <option>Mon</option><option>Tue</option><option>Wed</option>
        <option>Thu</option><option>Fri</option><option>Sat</option>
      </select>
      <input name="start" type="time" required>
      <input name="end" type="time" required>
      <input name="room" placeholder="Room or lab" required>
      <input type="hidden" name="action" value="add">
      <button type="submit">Add Class</button>
    </form>

    <div class="table-wrap">
      <table class="timetable-table">
        <thead>
          <tr><th>Course</th><th>Day</th><th>Start</th><th>End</th><th>Room</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="6" class="empty-row">No classes yet.</td></tr>
        <?php else:
          foreach ($rows as $r): ?>
            <tr>
              <td><?=htmlspecialchars($r['course'])?></td>
              <td><span class="day-pill"><?=htmlspecialchars($r['day'])?></span></td>
              <td><?=htmlspecialchars($r['start'])?></td>
              <td><?=htmlspecialchars($r['end'])?></td>
              <td><?=htmlspecialchars($r['room'])?></td>
              <td class="actions admin-actions">
                <form method="post" action="manage_timetable.php"><input type="hidden" name="csrf" value="<?=htmlspecialchars(csrf_token())?>"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?=$r['id']?>"><button type="submit">Edit</button></form>
                <form method="post" action="manage_timetable.php" onsubmit="return confirm('Delete this class?')"><input type="hidden" name="csrf" value="<?=htmlspecialchars(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button type="submit">Delete</button></form>
              </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
</body>
</html>
