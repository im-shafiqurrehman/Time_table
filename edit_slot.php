<?php
require_once __DIR__ . '/includes/auth_check.php';
require_admin();
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Edit Slot';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error = '';

try {
    $pdo = get_db();
} catch (Throwable $e) {
    $pdo = null;
    $error = 'Database connection is not ready yet.';
}

$departments = $teachers = $rooms = $courses = [];
$slot = [];

if ($pdo) {
    $departments = $pdo->query('SELECT id, name, code FROM departments ORDER BY name')->fetchAll();
    $teachers = $pdo->query('SELECT id, name FROM teachers ORDER BY name')->fetchAll();
    $rooms = $pdo->query('SELECT id, room_number, building FROM rooms ORDER BY building, room_number')->fetchAll();
    $courses = $pdo->query('SELECT id, course_code, course_name FROM courses ORDER BY course_code')->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM timetable_slots WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $slot = $stmt->fetch() ?: [];
    if (!$slot) {
        $error = 'Timetable slot not found.';
    }
}

$values = $slot ?: [
    'department_id' => '',
    'semester' => '',
    'section' => '',
    'session' => 'Evening',
    'day' => 'Monday',
    'display_time_start' => '02:00:00',
    'display_time_end' => '03:30:00',
    'course_id' => '',
    'teacher_id' => '',
    'room_id' => '',
    'slot_type' => 'Theory',
    'academic_year' => '2025-2026',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $values = array_merge($values, $_POST);
        $start = $values['display_time_start'] . ':00';
        $end = $values['display_time_end'] . ':00';

        $checks = [
            ['label' => 'teacher', 'sql' => 'SELECT id FROM timetable_slots WHERE id <> :id AND teacher_id = :teacher_id AND day = :day AND actual_time_start < :end_time AND actual_time_end > :start_time LIMIT 1', 'params' => [':id' => $id, ':teacher_id' => $values['teacher_id'], ':day' => $values['day'], ':start_time' => $start, ':end_time' => $end]],
            ['label' => 'room', 'sql' => 'SELECT id FROM timetable_slots WHERE id <> :id AND room_id = :room_id AND day = :day AND actual_time_start < :end_time AND actual_time_end > :start_time LIMIT 1', 'params' => [':id' => $id, ':room_id' => $values['room_id'], ':day' => $values['day'], ':start_time' => $start, ':end_time' => $end]],
            ['label' => 'department', 'sql' => 'SELECT id FROM timetable_slots WHERE id <> :id AND department_id = :department_id AND semester = :semester AND section = :section AND day = :day AND actual_time_start < :end_time AND actual_time_end > :start_time LIMIT 1', 'params' => [':id' => $id, ':department_id' => $values['department_id'], ':semester' => $values['semester'], ':section' => $values['section'], ':day' => $values['day'], ':start_time' => $start, ':end_time' => $end]],
        ];

        foreach ($checks as $check) {
            $stmt = $pdo->prepare($check['sql']);
            $stmt->execute($check['params']);
            if ($stmt->fetchColumn()) {
                $error = ucfirst($check['label']) . ' conflict found for the selected time slot.';
                break;
            }
        }

        if (empty($error)) {
            $stmt = $pdo->prepare(
                'UPDATE timetable_slots SET department_id = :department_id, course_id = :course_id, teacher_id = :teacher_id, room_id = :room_id, day = :day, display_time_start = :display_time_start, display_time_end = :display_time_end, actual_time_start = :actual_time_start, actual_time_end = :actual_time_end, semester = :semester, section = :section, slot_type = :slot_type, academic_year = :academic_year, session = :session WHERE id = :id'
            );
            $stmt->execute([
                ':department_id' => $values['department_id'],
                ':course_id' => $values['course_id'],
                ':teacher_id' => $values['teacher_id'],
                ':room_id' => $values['room_id'],
                ':day' => $values['day'],
                ':display_time_start' => $values['display_time_start'],
                ':display_time_end' => $values['display_time_end'],
                ':actual_time_start' => $values['display_time_start'] . ':00',
                ':actual_time_end' => $values['display_time_end'] . ':00',
                ':semester' => $values['semester'],
                ':section' => $values['section'],
                ':slot_type' => $values['slot_type'],
                ':academic_year' => $values['academic_year'],
                ':session' => $values['session'],
                ':id' => $id,
            ]);

            header('Location: timetable.php');
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="table-card" style="padding:22px; max-width: 1100px;">
  <div class="board-toolbar">
    <div>
      <p class="eyebrow">Timetable Slots</p>
      <h2 style="margin:0;color:#14213b;">Edit timetable slot</h2>
    </div>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post" class="auth-form" style="grid-template-columns: repeat(2, minmax(0, 1fr)); display:grid; gap:14px;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= htmlspecialchars((string)$id) ?>">

    <label><span>Department</span>
      <select name="department_id" required>
        <option value="">Select department</option>
        <?php foreach ($departments as $department): ?>
          <option value="<?= htmlspecialchars((string)$department['id']) ?>" <?= $values['department_id'] == $department['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($department['name'] . ' (' . $department['code'] . ')') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label><span>Semester</span><input type="number" name="semester" min="1" max="8" value="<?= htmlspecialchars((string)$values['semester']) ?>" required></label>
    <label><span>Section</span><input type="text" name="section" maxlength="5" value="<?= htmlspecialchars((string)$values['section']) ?>" required></label>
    <label><span>Session</span>
      <select name="session" required>
        <option <?= ($values['session'] ?? '') === 'Morning' ? 'selected' : '' ?>>Morning</option>
        <option <?= ($values['session'] ?? '') === 'Evening' ? 'selected' : '' ?>>Evening</option>
      </select>
    </label>

    <label><span>Day</span>
      <select name="day" required>
        <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day): ?>
          <option <?= ($values['day'] ?? '') === $day ? 'selected' : '' ?>><?= htmlspecialchars($day) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label><span>Display Time Start</span><input type="time" name="display_time_start" value="<?= htmlspecialchars(substr((string)$values['display_time_start'], 0, 5)) ?>" required></label>
    <label><span>Display Time End</span><input type="time" name="display_time_end" value="<?= htmlspecialchars(substr((string)$values['display_time_end'], 0, 5)) ?>" required></label>
    <label><span>Course</span>
      <select name="course_id" required>
        <option value="">Select course</option>
        <?php foreach ($courses as $course): ?>
          <option value="<?= htmlspecialchars((string)$course['id']) ?>" <?= $values['course_id'] == $course['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label><span>Teacher</span>
      <select name="teacher_id" required>
        <option value="">Select teacher</option>
        <?php foreach ($teachers as $teacher): ?>
          <option value="<?= htmlspecialchars((string)$teacher['id']) ?>" <?= $values['teacher_id'] == $teacher['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($teacher['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label><span>Room</span>
      <select name="room_id" required>
        <option value="">Select room</option>
        <?php foreach ($rooms as $room): ?>
          <option value="<?= htmlspecialchars((string)$room['id']) ?>" <?= $values['room_id'] == $room['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($room['building'] . ' - ' . $room['room_number']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label><span>Type</span>
      <select name="slot_type" required>
        <option <?= ($values['slot_type'] ?? '') === 'Theory' ? 'selected' : '' ?>>Theory</option>
        <option <?= ($values['slot_type'] ?? '') === 'Lab' ? 'selected' : '' ?>>Lab</option>
      </select>
    </label>

    <label><span>Academic Year</span><input type="text" name="academic_year" value="<?= htmlspecialchars((string)$values['academic_year']) ?>" required></label>

    <div style="grid-column: 1 / -1; display:flex; gap:12px; justify-content:flex-end; margin-top:8px;">
      <a class="btn btn-dark" href="timetable.php">Cancel</a>
      <button class="btn btn-primary" type="submit">Save Changes</button>
    </div>
  </form>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>