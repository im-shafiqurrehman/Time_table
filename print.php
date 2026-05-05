<?php
require_once __DIR__ . '/config/db.php';

$filters = [
    'department' => 'Information Sciences',
    'semester' => '6',
    'section' => 'A',
    'session' => 'Evening',
    'academic_year' => '2025-2026',
];

$slots = [];
try {
    $pdo = get_db();
    $slots = $pdo->query(
        'SELECT ts.*, c.course_code, c.course_name, c.credit_hours, t.name AS teacher_name, r.room_number, r.building
         FROM timetable_slots ts
         INNER JOIN courses c ON c.id = ts.course_id
         INNER JOIN teachers t ON t.id = ts.teacher_id
         INNER JOIN rooms r ON r.id = ts.room_id
        ORDER BY CASE ts.day
          WHEN "Monday" THEN 1 WHEN "Tuesday" THEN 2 WHEN "Wednesday" THEN 3
          WHEN "Thursday" THEN 4 WHEN "Friday" THEN 5 WHEN "Saturday" THEN 6
          ELSE 7 END,
        ts.display_time_start'
    )->fetchAll();
} catch (Throwable $e) {
    $slots = [];
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$timeSlots = [
    ['start' => '02:00', 'end' => '03:30', 'label' => '02:00-03:30'],
    ['start' => '03:30', 'end' => '05:00', 'label' => '03:30-05:00'],
    ['start' => '05:00', 'end' => '06:30', 'label' => '05:00-06:30'],
    ['start' => '06:30', 'end' => '08:00', 'label' => '06:30-08:00'],
];

$slotMap = [];
foreach ($slots as $slot) {
    $slotMap[$slot['day']][$slot['display_time_start'] . '-' . $slot['display_time_end']] = $slot;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Print Timetable</title>
  <link rel="stylesheet" href="style.css">
  <style>
    @media print {
      body { background: #fff; }
      .no-print { display: none !important; }
      .table-card { box-shadow: none; border: 0; }
      .board-table th { background: #f0f0f0 !important; color: #000 !important; }
      .slot-card { box-shadow: none !important; border-color: #888 !important; color: #000 !important; }
      .slot-card * { color: #000 !important; }
    }
  </style>
</head>
<body>
<main class="page-shell">
  <section class="table-card" style="padding:22px;">
    <div class="board-toolbar">
      <div>
        <h2 style="margin:0;color:#14213b;">Department: <?= htmlspecialchars($filters['department']) ?></h2>
        <p style="margin:8px 0 0;color:#5f6b82;">Semester <?= htmlspecialchars($filters['semester']) ?> | Section <?= htmlspecialchars($filters['section']) ?> | <?= htmlspecialchars($filters['session']) ?> | Academic Year <?= htmlspecialchars($filters['academic_year']) ?></p>
      </div>
      <div class="board-actions no-print">
        <button class="btn btn-primary" onclick="window.print()">Print</button>
        <a class="btn btn-dark" href="timetable.php">Back</a>
      </div>
    </div>
  </section>

  <section class="table-card">
    <div class="table-wrap">
      <table class="board-table">
        <thead>
          <tr>
            <th class="day-head">Day</th>
            <?php foreach ($timeSlots as $timeSlot): ?><th><?= htmlspecialchars($timeSlot['label']) ?></th><?php endforeach; ?>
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
                      <span class="slot-code"><?= htmlspecialchars($slot['course_code'] ?? '') ?></span>
                      <div class="slot-title"><?= htmlspecialchars($slot['course_name'] ?? '') ?></div>
                      <div class="slot-meta">
                        <div><strong><?= htmlspecialchars($slot['credit_hours'] ?? '') ?></strong></div>
                        <div class="slot-type"><?= htmlspecialchars($slot['slot_type'] ?? '') ?></div>
                        <div>[<?= htmlspecialchars(substr((string)($slot['display_time_start'] ?? ''), 0, 5)) ?>-<?= htmlspecialchars(substr((string)($slot['display_time_end'] ?? ''), 0, 5)) ?>]</div>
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
