<?php
require_once __DIR__ . '/includes/auth_check.php';
require_admin();
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Teachers';
$error = $success = '';
$edit = ['id' => '', 'name' => '', 'employee_id' => '', 'department_id' => '', 'email' => '', 'phone' => ''];

try {
    $pdo = get_db();
    $departments = $pdo->query('SELECT id, name, code FROM departments ORDER BY name')->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf($_POST['csrf'] ?? '')) {
            $error = 'Invalid request.';
        } else {
            $action = $_POST['action'] ?? 'add';
            if ($action === 'delete') {
                $stmt = $pdo->prepare('DELETE FROM teachers WHERE id = :id');
                $stmt->execute([':id' => (int)($_POST['id'] ?? 0)]);
                $success = 'Teacher deleted.';
            } else {
                $data = [
                    ':name' => trim($_POST['name'] ?? ''),
                    ':employee_id' => trim($_POST['employee_id'] ?? ''),
                    ':department_id' => (int)($_POST['department_id'] ?? 0),
                    ':email' => trim($_POST['email'] ?? ''),
                    ':phone' => trim($_POST['phone'] ?? ''),
                ];
                if ($data[':name'] === '' || $data[':employee_id'] === '' || $data[':department_id'] === 0 || $data[':email'] === '') {
                    $error = 'Please fill all required fields.';
                } else {
                    if ($action === 'update') {
                        $stmt = $pdo->prepare('UPDATE teachers SET name = :name, employee_id = :employee_id, department_id = :department_id, email = :email, phone = :phone WHERE id = :id');
                        $stmt->execute($data + [':id' => (int)($_POST['id'] ?? 0)]);
                        $success = 'Teacher updated.';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO teachers (name, employee_id, department_id, email, phone) VALUES (:name, :employee_id, :department_id, :email, :phone)');
                        $stmt->execute($data);
                        $success = 'Teacher added.';
                    }
                }
            }
        }
    }

    if (!empty($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM teachers WHERE id = :id');
        $stmt->execute([':id' => (int)$_GET['edit']]);
        $row = $stmt->fetch();
        if ($row) $edit = $row;
    }

    $teachers = $pdo->query('SELECT t.*, d.name AS department_name FROM teachers t INNER JOIN departments d ON d.id = t.department_id ORDER BY t.name')->fetchAll();
} catch (Throwable $e) {
    $departments = [];
    $teachers = [];
    $error = $error ?: 'Database connection is not ready yet.';
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="table-card" style="padding:22px; margin-bottom:20px; max-width: 1200px;">
  <div class="board-toolbar"><div><p class="eyebrow">Master Data</p><h2 style="margin:0;color:#14213b;">Teachers</h2></div></div>
  <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert" style="background:rgba(26,115,232,0.08);color:#1a73e8;"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <form method="post" class="auth-form" style="grid-template-columns: repeat(2, minmax(0, 1fr)); display:grid; gap:14px; margin-bottom:20px;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= htmlspecialchars((string)$edit['id']) ?>">
    <input type="hidden" name="action" value="<?= $edit['id'] ? 'update' : 'add' ?>">
    <label><span>Name</span><input name="name" value="<?= htmlspecialchars($edit['name']) ?>" required></label>
    <label><span>Employee ID</span><input name="employee_id" value="<?= htmlspecialchars($edit['employee_id']) ?>" required></label>
    <label><span>Department</span>
      <select name="department_id" required>
        <option value="">Select department</option>
        <?php foreach ($departments as $department): ?>
          <option value="<?= htmlspecialchars((string)$department['id']) ?>" <?= $edit['department_id'] == $department['id'] ? 'selected' : '' ?>><?= htmlspecialchars($department['name'] . ' (' . $department['code'] . ')') ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><span>Email</span><input type="email" name="email" value="<?= htmlspecialchars($edit['email']) ?>" required></label>
    <label><span>Phone</span><input name="phone" value="<?= htmlspecialchars($edit['phone']) ?>"></label>
    <div style="grid-column:1/-1;display:flex;justify-content:flex-end;gap:10px;">
      <?php if ($edit['id']): ?><a class="btn btn-dark" href="teachers.php">Cancel</a><?php endif; ?>
      <button class="btn btn-primary" type="submit"><?= $edit['id'] ? 'Update Teacher' : 'Add Teacher' ?></button>
    </div>
  </form>
  <div class="table-wrap">
    <table class="timetable-table" style="min-width: 920px;">
      <thead><tr><th>Name</th><th>Employee ID</th><th>Department</th><th>Email</th><th>Phone</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($teachers as $teacher): ?>
          <tr>
            <td><?= htmlspecialchars($teacher['name']) ?></td>
            <td><?= htmlspecialchars($teacher['employee_id']) ?></td>
            <td><?= htmlspecialchars($teacher['department_name']) ?></td>
            <td><?= htmlspecialchars($teacher['email']) ?></td>
            <td><?= htmlspecialchars($teacher['phone']) ?></td>
            <td class="actions">
              <a class="btn btn-dark" href="teacher_schedule.php?id=<?= htmlspecialchars((string)$teacher['id']) ?>">Schedule</a>
              <a class="btn btn-dark" href="teachers.php?edit=<?= htmlspecialchars((string)$teacher['id']) ?>">Edit</a>
              <form method="post" style="display:inline;" onsubmit="return confirm('Delete this teacher?')">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= htmlspecialchars((string)$teacher['id']) ?>">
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
