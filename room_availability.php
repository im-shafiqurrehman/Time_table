<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Room Availability';
$roomId = (int)($_GET['id'] ?? 0);
$room = null;
$slots = [];

try {
    $pdo = get_db();
    if ($roomId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = :id');
        $stmt->execute([':id' => $roomId]);
        $room = $stmt->fetch();

        $stmt = $pdo->prepare(
            'SELECT ts.day, ts.display_time_start, ts.display_time_end, ts.slot_type, c.course_code, c.course_name, t.name AS teacher_name
             FROM timetable_slots ts
             INNER JOIN courses c ON c.id = ts.course_id
             INNER JOIN teachers t ON t.id = ts.teacher_id
             WHERE ts.room_id = :room_id
             ORDER BY CASE ts.day
               WHEN "Monday" THEN 1 WHEN "Tuesday" THEN 2 WHEN "Wednesday" THEN 3
               WHEN "Thursday" THEN 4 WHEN "Friday" THEN 5 WHEN "Saturday" THEN 6
               ELSE 7 END,
             ts.display_time_start'
        );
        $stmt->execute([':room_id' => $roomId]);
        $slots = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    $slots = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="table-card" style="padding:22px; max-width: 1200px;">
  <div class="board-toolbar">
    <div>
      <p class="eyebrow">Room Availability</p>
      <h2 style="margin:0;color:#14213b;"><?= $room ? htmlspecialchars($room['room_number']) : 'Room not found' ?></h2>
      <?php if ($room): ?><p style="margin:8px 0 0;color:#5f6b82;"><?= htmlspecialchars($room['building']) ?> | Capacity <?= htmlspecialchars((string)$room['capacity']) ?> | <?= htmlspecialchars($room['type']) ?></p><?php endif; ?>
    </div>
  </div>

  <div class="table-wrap">
    <table class="timetable-table" style="min-width: 960px;">
      <thead><tr><th>Day</th><th>Time</th><th>Status</th><th>Course</th><th>Teacher</th></tr></thead>
      <tbody>
        <?php if (!$slots): ?>
          <tr><td colspan="5" class="empty-row">No booked slots for this room.</td></tr>
        <?php else: foreach ($slots as $slot): ?>
          <tr>
            <td><?= htmlspecialchars($slot['day']) ?></td>
            <td><?= htmlspecialchars(substr((string)$slot['display_time_start'], 0, 5) . ' - ' . substr((string)$slot['display_time_end'], 0, 5)) ?></td>
            <td><span class="day-pill"><?= htmlspecialchars($slot['slot_type']) ?></span></td>
            <td><?= htmlspecialchars($slot['course_code'] . ' - ' . $slot['course_name']) ?></td>
            <td><?= htmlspecialchars($slot['teacher_name']) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
