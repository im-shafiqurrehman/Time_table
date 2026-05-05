<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Teacher Schedule';
$teacherId = (int)($_GET['id'] ?? 0);
$teacher = null;
$schedule = [];

try {
    $pdo = get_db();
    if ($teacherId > 0) {
        $stmt = $pdo->prepare('SELECT t.*, d.name AS department_name FROM teachers t INNER JOIN departments d ON d.id = t.department_id WHERE t.id = :id');
        $stmt->execute([':id' => $teacherId]);
        $teacher = $stmt->fetch();

        $stmt = $pdo->prepare(
            'SELECT ts.day, ts.display_time_start, ts.display_time_end, ts.slot_type, ts.semester, ts.section, ts.session, c.course_code, c.course_name, r.room_number, r.building
             FROM timetable_slots ts
             INNER JOIN courses c ON c.id = ts.course_id
             INNER JOIN rooms r ON r.id = ts.room_id
             WHERE ts.teacher_id = :teacher_id
             ORDER BY CASE ts.day
               WHEN "Monday" THEN 1 WHEN "Tuesday" THEN 2 WHEN "Wednesday" THEN 3
               WHEN "Thursday" THEN 4 WHEN "Friday" THEN 5 WHEN "Saturday" THEN 6
               ELSE 7 END,
             ts.display_time_start'
        );
        $stmt->execute([':teacher_id' => $teacherId]);
        $schedule = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    $schedule = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="table-card" style="padding:22px; max-width: 1200px;">
  <div class="board-toolbar">
    <div>
      <p class="eyebrow">Teacher Schedule</p>
      <h2 style="margin:0;color:#14213b;"><?= $teacher ? htmlspecialchars($teacher['name']) : 'Teacher not found' ?></h2>
      <?php if ($teacher): ?><p style="margin:8px 0 0;color:#5f6b82;"><?= htmlspecialchars($teacher['department_name']) ?> | <?= htmlspecialchars($teacher['email']) ?></p><?php endif; ?>
    </div>
  </div>

  <div class="table-wrap">
    <table class="timetable-table" style="min-width: 960px;">
      <thead><tr><th>Day</th><th>Course</th><th>Type</th><th>Display Time</th><th>Actual Time</th><th>Room</th></tr></thead>
      <tbody>
        <?php if (!$schedule): ?>
          <tr><td colspan="6" class="empty-row">No timetable assigned.</td></tr>
        <?php else: foreach ($schedule as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['day']) ?></td>
            <td><?= htmlspecialchars($row['course_code'] . ' - ' . $row['course_name']) ?></td>
            <td><?= htmlspecialchars($row['slot_type']) ?></td>
            <td><?= htmlspecialchars(substr((string)$row['display_time_start'], 0, 5) . ' - ' . substr((string)$row['display_time_end'], 0, 5)) ?></td>
            <td><?= htmlspecialchars(substr((string)$row['display_time_start'], 0, 5) . ' - ' . substr((string)$row['display_time_end'], 0, 5)) ?></td>
            <td><?= htmlspecialchars($row['building'] . ' ' . $row['room_number']) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
