<?php
require_once __DIR__ . '/includes/auth_check.php';
require_admin();
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Courses';
$error = $success = '';
$edit = ['id' => '', 'course_code' => '', 'course_name' => '', 'credit_hours' => '', 'department_id' => '', 'type' => 'Theory'];
$departmentFilter = $_GET['department_id'] ?? '';

try {
    $pdo = get_db();
    $departments = $pdo->query('SELECT id, name, code FROM departments ORDER BY name')->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf($_POST['csrf'] ?? '')) {
            $error = 'Invalid request.';
        } else {
            $action = $_POST['action'] ?? 'add';
            if ($action === 'delete') {
                $stmt = $pdo->prepare('DELETE FROM courses WHERE id = :id');
                $stmt->execute([':id' => (int)($_POST['id'] ?? 0)]);
                $success = 'Course deleted.';
            } else {
                $data = [
                    ':course_code' => trim($_POST['course_code'] ?? ''),
                    ':course_name' => trim($_POST['course_name'] ?? ''),
                    ':credit_hours' => trim($_POST['credit_hours'] ?? ''),
                    ':department_id' => (int)($_POST['department_id'] ?? 0),
                    ':type' => trim($_POST['type'] ?? 'Theory'),
                ];
                if ($data[':course_code'] === '' || $data[':course_name'] === '' || $data[':credit_hours'] === '' || $data[':department_id'] === 0) {
                    $error = 'Please fill all required fields.';
                } else {
                    if ($action === 'update') {
                        $stmt = $pdo->prepare('UPDATE courses SET course_code = :course_code, course_name = :course_name, credit_hours = :credit_hours, department_id = :department_id, type = :type WHERE id = :id');
                        $stmt->execute($data + [':id' => (int)($_POST['id'] ?? 0)]);
                        $success = 'Course updated.';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO courses (course_code, course_name, credit_hours, department_id, type) VALUES (:course_code, :course_name, :credit_hours, :department_id, :type)');
                        $stmt->execute($data);
                        $success = 'Course added.';
                    }
                }
            }
        }
    }

    if (!empty($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM courses WHERE id = :id');
        $stmt->execute([':id' => (int)$_GET['edit']]);
        $row = $stmt->fetch();
        if ($row) $edit = $row;
    }

    $sql = 'SELECT c.*, d.name AS department_name FROM courses c INNER JOIN departments d ON d.id = c.department_id';
    $params = [];
    if ($departmentFilter !== '') {
        $sql .= ' WHERE c.department_id = :department_id';
        $params[':department_id'] = (int)$departmentFilter;
    }
    $sql .= ' ORDER BY c.course_code';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $courses = $stmt->fetchAll();
} catch (Throwable $e) {
    $departments = [];
    $courses = [];
    $error = $error ?: 'Database connection is not ready yet.';
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="table-card" style="padding:22px; margin-bottom:20px; max-width: 1200px;">
  <div class="board-toolbar"><div><p class="eyebrow">Master Data</p><h2 style="margin:0;color:#14213b;">Courses</h2></div></div>
  <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert" style="background:rgba(26,115,232,0.08);color:#1a73e8;"><?= htmlspecialchars($success) ?></div><?php endif; ?>

  <form method="get" class="filters" style="margin-bottom: 18px;">
    <select name="department_id">
      <option value="">Filter by department</option>
      <?php foreach ($departments as $department): ?>
        <option value="<?= htmlspecialchars((string)$department['id']) ?>" <?= (string)$departmentFilter === (string)$department['id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($department['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">Apply Filter</button>
  </form>

  <form method="post" class="auth-form" style="grid-template-columns: repeat(2, minmax(0, 1fr)); display:grid; gap:14px; margin-bottom:20px;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= htmlspecialchars((string)$edit['id']) ?>">
    <input type="hidden" name="action" value="<?= $edit['id'] ? 'update' : 'add' ?>">
    <label><span>Course Code</span><input name="course_code" value="<?= htmlspecialchars($edit['course_code']) ?>" required></label>
    <label><span>Course Name</span><input name="course_name" value="<?= htmlspecialchars($edit['course_name']) ?>" required></label>
    <label><span>Credit Hours</span><input name="credit_hours" value="<?= htmlspecialchars($edit['credit_hours']) ?>" required></label>
    <label><span>Department</span>
      <select name="department_id" required>
        <option value="">Select department</option>
        <?php foreach ($departments as $department): ?>
          <option value="<?= htmlspecialchars((string)$department['id']) ?>" <?= $edit['department_id'] == $department['id'] ? 'selected' : '' ?>><?= htmlspecialchars($department['name'] . ' (' . $department['code'] . ')') ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><span>Type</span>
      <select name="type">
        <?php foreach (['Theory','Lab','NonCredited'] as $type): ?>
          <option <?= ($edit['type'] ?? '') === $type ? 'selected' : '' ?>><?= htmlspecialchars($type) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div style="grid-column:1/-1;display:flex;justify-content:flex-end;gap:10px;">
      <?php if ($edit['id']): ?><a class="btn btn-dark" href="courses.php">Cancel</a><?php endif; ?>
      <button class="btn btn-primary" type="submit"><?= $edit['id'] ? 'Update Course' : 'Add Course' ?></button>
    </div>
  </form>

  <div class="table-wrap">
    <table class="timetable-table" style="min-width: 920px;">
      <thead><tr><th>Code</th><th>Name</th><th>Credits</th><th>Department</th><th>Type</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($courses as $course): ?>
          <tr>
            <td><?= htmlspecialchars($course['course_code']) ?></td>
            <td><?= htmlspecialchars($course['course_name']) ?></td>
            <td><?= htmlspecialchars($course['credit_hours']) ?></td>
            <td><?= htmlspecialchars($course['department_name']) ?></td>
            <td><?= htmlspecialchars($course['type']) ?></td>
            <td class="actions">
              <a class="btn btn-dark" href="courses.php?edit=<?= htmlspecialchars((string)$course['id']) ?>">Edit</a>
              <form method="post" style="display:inline;" onsubmit="return confirm('Delete this course?')">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= htmlspecialchars((string)$course['id']) ?>">
                <button class="btn btn-primary" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
