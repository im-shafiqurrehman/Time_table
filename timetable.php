<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Timetable';

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$timeSlots = [
    ['start' => '02:00', 'end' => '03:30', 'label' => '02:00-03:30'],
    ['start' => '03:30', 'end' => '05:00', 'label' => '03:30-05:00'],
    ['start' => '05:00', 'end' => '06:30', 'label' => '05:00-06:30'],
    ['start' => '06:30', 'end' => '08:00', 'label' => '06:30-08:00'],
];

$selected = [
    'department' => $_GET['department'] ?? 'Information Sciences',
    'semester' => $_GET['semester'] ?? '6',
    'section' => $_GET['section'] ?? 'A',
    'session' => $_GET['session'] ?? 'Evening',
    'academic_year' => $_GET['academic_year'] ?? '2025-2026',
];

$slots = [];
try {
    $pdo = get_db();
    $query = $pdo->query(
        'SELECT ts.*, c.course_code, c.course_name, c.credit_hours, t.name AS teacher_name, r.room_number, r.building
         FROM timetable_slots ts
         INNER JOIN courses c ON c.id = ts.course_id
         INNER JOIN teachers t ON t.id = ts.teacher_id
         INNER JOIN rooms r ON r.id = ts.room_id
        ORDER BY CASE ts.day
          WHEN "Monday" THEN 1 WHEN "Tuesday" THEN 2 WHEN "Wednesday" THEN 3
          WHEN "Thursday" THEN 4 WHEN "Friday" THEN 5 WHEN "Saturday" THEN 6
          ELSE 7 END,
        ts.actual_time_start'
    );
    $slots = $query->fetchAll();
} catch (Throwable $e) {
    $slots = [
        [
          'day' => 'Monday',
          'display_time_start' => '02:00:00',
          'display_time_end' => '03:30:00',
            'course_code' => 'COMP3149',
            'course_name' => 'Compiler Construction',
            'credit_hours' => '3(2+1)',
            'slot_type' => 'Theory',
            'teacher_name' => 'Dr. Shahid Naseem',
            'room_number' => '209',
            'building' => 'Academic Block',
        ],
        [
          'day' => 'Wednesday',
          'display_time_start' => '05:00:00',
          'display_time_end' => '06:30:00',
            'course_code' => 'COMP3110',
            'course_name' => 'Database Systems Lab',
            'credit_hours' => '1(0+1)',
            'slot_type' => 'Lab',
            'teacher_name' => 'Dr. Ayesha Khan',
            'room_number' => 'Lab-1',
            'building' => 'Academic Block',
        ],
    ];
}

$slotMap = [];
foreach ($slots as $slot) {
    $slotMap[$slot['day']][$slot['display_time_start'] . '-' . $slot['display_time_end']] = $slot;
}

$user = current_user();
$isAdmin = (($user['role'] ?? '') === 'admin');

require_once __DIR__ . '/includes/header.php';
?>

<section class="table-card" style="padding:22px; margin-bottom:20px;">
  <div class="board-toolbar">
    <div>
      <p class="eyebrow">Timetable Board</p>
      <h2 style="margin:0;color:#14213b;">Spring 2026 - BSCS Semester 6 (Evening) Section A</h2>
      <p style="margin:8px 0 0;color:#5f6b82;">Department: Information Sciences, Division of Science & Technology, Lahore</p>
    </div>
    <div class="board-actions">
      <?php if ($isAdmin): ?>
        <a class="btn add-slot-link" href="add_slot.php">+ Add Slot</a>
      <?php endif; ?>
      <a class="btn btn-primary" href="print.php">Print Timetable</a>
    </div>
  </div>

  <form class="filters" method="get">
    <select name="department">
      <option><?= htmlspecialchars($selected['department']) ?></option>
    </select>
    <select name="semester">
      <option><?= htmlspecialchars($selected['semester']) ?></option>
    </select>
    <select name="section">
      <option><?= htmlspecialchars($selected['section']) ?></option>
    </select>
    <select name="session">
      <option><?= htmlspecialchars($selected['session']) ?></option>
    </select>
    <input name="academic_year" value="<?= htmlspecialchars($selected['academic_year']) ?>" />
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
              <?php $slot = $slotMap[$day][$timeSlot['start'] . ':00-' . $timeSlot['end'] . ':00'] ?? null; ?>
              <td class="time-slot <?= $slot ? '' : 'empty' ?>">
                <?php if ($slot): ?>
                  <div class="slot-card <?= strtolower($slot['slot_type'] ?? 'theory') ?>">
                    <?php if ($isAdmin): ?>
                      <div class="slot-actions">
                        <a class="icon-btn" href="edit_slot.php?id=<?= htmlspecialchars((string)($slot['id'] ?? 0)) ?>" aria-label="Edit slot">✏️</a>
                        <a class="icon-btn" href="delete_slot.php?id=<?= htmlspecialchars((string)($slot['id'] ?? 0)) ?>" aria-label="Delete slot" onclick="return confirm('Delete this slot?')">🗑️</a>
                      </div>
                    <?php endif; ?>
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
                <?php else: ?>
                  <?php if ($isAdmin): ?>
                    <a class="add-slot-btn btn add-slot-link" href="add_slot.php" aria-label="Add slot">+</a>
                  <?php else: ?>
                    <div style="color:#6c7488; font-weight:700;">&mdash;</div>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>