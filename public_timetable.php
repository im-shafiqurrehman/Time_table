<?php
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Public Timetable';
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$timeSlots = [
    ['start' => '02:00', 'end' => '03:30', 'label' => '02:00-03:30'],
    ['start' => '03:30', 'end' => '05:00', 'label' => '03:30-05:00'],
    ['start' => '05:00', 'end' => '06:30', 'label' => '05:00-06:30'],
    ['start' => '06:30', 'end' => '08:00', 'label' => '06:30-08:00'],
];

$pdo = get_db();
$departments = $pdo->query('SELECT id, name, code FROM departments ORDER BY name')->fetchAll();
$selectedDepartment = (int)($_GET['department_id'] ?? ($departments[0]['id'] ?? 0));

$stmt = $pdo->prepare(
    'SELECT ts.*, c.course_code, c.course_name, c.credit_hours, t.name AS teacher_name, r.room_number, r.building
     FROM timetable_slots ts
     INNER JOIN courses c ON c.id = ts.course_id
     INNER JOIN teachers t ON t.id = ts.teacher_id
     INNER JOIN rooms r ON r.id = ts.room_id
     WHERE ts.department_id = :department_id
     ORDER BY CASE ts.day
        WHEN "Monday" THEN 1 WHEN "Tuesday" THEN 2 WHEN "Wednesday" THEN 3
        WHEN "Thursday" THEN 4 WHEN "Friday" THEN 5 WHEN "Saturday" THEN 6
        ELSE 7 END,
     ts.display_time_start'
);
$stmt->execute([':department_id' => $selectedDepartment]);
$slots = $stmt->fetchAll();

$slotMap = [];
foreach ($slots as $slot) {
  $slotMap[$slot['day']][substr((string) $slot['display_time_start'], 0, 5) . '-' . substr((string) $slot['display_time_end'], 0, 5)] = $slot;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="page-shell">
  <section class="hero-panel" style="margin-bottom:20px;">
    <div class="brand-row">
      <img class="brand-logo" src="image-1777830526700.png" alt="University of Education logo">
      <div class="brand-copy">
        <p class="eyebrow">University of Education</p>
        <h1>Public Timetable View</h1>
      </div>
    </div>
    <div class="hero-copy">
      <h2>View time slots by department</h2>
      <p>Select a department to browse its timetable. This is the user-facing route for schedule visibility without login.</p>
    </div>
    <div class="board-actions" style="margin-top:18px;">
      <a class="btn btn-dark" href="index.html">Home</a>
      <a class="btn btn-primary" href="login.php">Admin Login</a>
    </div>
  </section>

  <section class="table-card" style="padding:22px; margin-bottom:20px;">
    <form method="get" class="filters" style="align-items:center;">
      <select name="department_id">
        <?php foreach ($departments as $department): ?>
          <option value="<?= htmlspecialchars((string)$department['id']) ?>" <?= (string)$selectedDepartment === (string)$department['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($department['name'] . ' (' . $department['code'] . ')') ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-primary" type="submit">View Department</button>
    </form>
  </section>

  <section class="table-card">
    <div class="table-wrap">
      <table class="board-table">
        <thead>
          <tr>
            <th class="day-head">Day</th>
            <?php foreach ($timeSlots as $timeSlot): ?>
              <th><?= htmlspecialchars($timeSlot['label']) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($days as $day): ?>
            <tr>
              <td class="day-head"><?= htmlspecialchars(strtoupper($day)) ?></td>
              <?php foreach ($timeSlots as $timeSlot): ?>
                <?php $slot = $slotMap[$day][$timeSlot['start'] . '-' . $timeSlot['end']] ?? null; ?>
                <td class="time-slot <?= $slot ? '' : 'empty' ?>">
                  <?php if ($slot): ?>
                    <div class="slot-card <?= strtolower($slot['slot_type'] ?? 'theory') ?>">
                      <span class="slot-code"><?= htmlspecialchars($slot['course_code'] ?? '') ?></span>
                      <div class="slot-title"><?= htmlspecialchars($slot['course_name'] ?? '') ?></div>
                      <div class="slot-meta">
                        <div><strong><?= htmlspecialchars($slot['credit_hours'] ?? '') ?></strong></div>
                        <div class="slot-type"><?= htmlspecialchars($slot['slot_type'] ?? '') ?></div>
                        <div class="slot-time">[<?= htmlspecialchars(substr((string)($slot['display_time_start'] ?? ''), 0, 5)) ?>-<?= htmlspecialchars(substr((string)($slot['display_time_end'] ?? ''), 0, 5)) ?>]</div>
                        <div><?= htmlspecialchars($slot['teacher_name'] ?? '') ?></div>
                        <div><strong><?= htmlspecialchars(($slot['building'] ?? '') . ' ' . ($slot['room_number'] ?? '')) ?></strong></div>
                      </div>
                    </div>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
</body>
</html>
