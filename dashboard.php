<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Dashboard';
$user = current_user();
$isAdmin = (($user['role'] ?? '') === 'admin');

$stats = [
    'departments' => 0,
    'teachers' => 0,
    'rooms' => 0,
    'classes' => 0,
];
$recentActivity = [];

try {
    $pdo = get_db();
    $stats['departments'] = (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn();
    $stats['teachers'] = (int) $pdo->query('SELECT COUNT(*) FROM teachers')->fetchColumn();
    $stats['rooms'] = (int) $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
    $stats['classes'] = (int) $pdo->query('SELECT COUNT(*) FROM timetable_slots')->fetchColumn();

    $recentActivity = $pdo->query(
        'SELECT ts.day, ts.display_time_start, ts.display_time_end, c.course_code, c.course_name
         FROM timetable_slots ts
         INNER JOIN courses c ON c.id = ts.course_id
         ORDER BY ts.updated_at DESC, ts.id DESC
         LIMIT 5'
    )->fetchAll();
} catch (Throwable $e) {
  $recentActivity = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="card-grid">
  <article class="metric-card"><span>Total Departments</span><strong><?= htmlspecialchars((string)$stats['departments']) ?></strong></article>
  <article class="metric-card"><span>Total Teachers</span><strong><?= htmlspecialchars((string)$stats['teachers']) ?></strong></article>
  <article class="metric-card"><span>Total Rooms</span><strong><?= htmlspecialchars((string)$stats['rooms']) ?></strong></article>
  <article class="metric-card"><span>Total Classes This Week</span><strong><?= htmlspecialchars((string)$stats['classes']) ?></strong></article>
</section>

<section class="table-card" style="padding:22px; margin-bottom:20px;">
  <div class="board-toolbar">
    <div>
      <p class="eyebrow">Quick Links</p>
      <h2 style="margin:0;color:#14213b;">Manage the university timetable system</h2>
    </div>
    <div class="board-actions">
      <a class="btn btn-primary" href="timetable.php">Open Timetable</a>
      <?php if ($isAdmin): ?>
        <a class="btn btn-soft" href="departments.php">Departments</a>
        <a class="btn btn-soft" href="teachers.php">Teachers</a>
        <a class="btn btn-soft" href="rooms.php">Rooms</a>
        <a class="btn btn-soft" href="courses.php">Courses</a>
      <?php else: ?>
        <a class="btn btn-soft" href="public_timetable.php">Public Timetable</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="table-card" style="padding:22px;">
  <div class="board-toolbar">
    <div>
      <p class="eyebrow">Recent Activity</p>
      <h2 style="margin:0;color:#14213b;">Latest timetable updates</h2>
    </div>
  </div>

  <div class="table-wrap">
    <table class="timetable-table" style="min-width: 760px;">
      <thead>
        <tr><th>Course</th><th>Day</th><th>Time</th></tr>
      </thead>
      <tbody>
        <?php if (!$recentActivity): ?>
          <tr><td colspan="3" class="empty-row">No recent activity yet.</td></tr>
        <?php else: foreach ($recentActivity as $activity): ?>
          <tr>
            <td><?= htmlspecialchars(($activity['course_code'] ?? '') . ' - ' . ($activity['course_name'] ?? '')) ?></td>
            <td><?= htmlspecialchars($activity['day'] ?? '') ?></td>
            <td><?= htmlspecialchars(substr((string)($activity['display_time_start'] ?? ''), 0, 5) . ' - ' . substr((string)($activity['display_time_end'] ?? ''), 0, 5)) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>