<?php
require_once __DIR__ . '/includes/auth_check.php';
require_admin();
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Departments';
$error = $success = '';
$edit = ['id' => '', 'name' => '', 'code' => '', 'hod_name' => '', 'color_code' => '#1a73e8'];

try {
    $pdo = get_db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf($_POST['csrf'] ?? '')) {
            $error = 'Invalid request.';
        } else {
            $action = $_POST['action'] ?? 'add';
            if ($action === 'delete') {
                $stmt = $pdo->prepare('DELETE FROM departments WHERE id = :id');
                $stmt->execute([':id' => (int)($_POST['id'] ?? 0)]);
                $success = 'Department deleted.';
            } else {
                $data = [
                    ':name' => trim($_POST['name'] ?? ''),
                    ':code' => trim($_POST['code'] ?? ''),
                    ':hod_name' => trim($_POST['hod_name'] ?? ''),
                    ':color_code' => trim($_POST['color_code'] ?? '#1a73e8'),
                ];
                if ($data[':name'] === '' || $data[':code'] === '' || $data[':hod_name'] === '') {
                    $error = 'Please fill all required fields.';
                } else {
                    if ($action === 'update') {
                        $stmt = $pdo->prepare('UPDATE departments SET name = :name, code = :code, hod_name = :hod_name, color_code = :color_code WHERE id = :id');
                        $stmt->execute($data + [':id' => (int)($_POST['id'] ?? 0)]);
                        $success = 'Department updated.';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO departments (name, code, hod_name, color_code) VALUES (:name, :code, :hod_name, :color_code)');
                        $stmt->execute($data);
                        $success = 'Department added.';
                    }
                }
            }
        }
    }

    if (!empty($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM departments WHERE id = :id');
        $stmt->execute([':id' => (int)$_GET['edit']]);
        $row = $stmt->fetch();
        if ($row) {
            $edit = $row;
        }
    }

    $departments = $pdo->query('SELECT * FROM departments ORDER BY name')->fetchAll();
} catch (Throwable $e) {
    $departments = [];
    $error = $error ?: 'Database connection is not ready yet.';
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="table-card" style="padding:22px; margin-bottom:20px; max-width: 1100px;">
  <div class="board-toolbar">
    <div><p class="eyebrow">Master Data</p><h2 style="margin:0;color:#14213b;">Departments</h2></div>
  </div>

  <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert" style="background:rgba(26,115,232,0.08);color:#1a73e8;"><?= htmlspecialchars($success) ?></div><?php endif; ?>

  <form method="post" class="auth-form" style="grid-template-columns: repeat(2, minmax(0, 1fr)); display:grid; gap:14px; margin-bottom:20px;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= htmlspecialchars((string)$edit['id']) ?>">
    <input type="hidden" name="action" value="<?= $edit['id'] ? 'update' : 'add' ?>">
    <label><span>Name</span><input name="name" value="<?= htmlspecialchars($edit['name']) ?>" required></label>
    <label><span>Code</span><input name="code" value="<?= htmlspecialchars($edit['code']) ?>" required></label>
    <label><span>HOD Name</span><input name="hod_name" value="<?= htmlspecialchars($edit['hod_name']) ?>" required></label>
    <label><span>Color Code</span><input name="color_code" value="<?= htmlspecialchars($edit['color_code']) ?>" required></label>
    <div style="grid-column:1/-1;display:flex;justify-content:flex-end;gap:10px;">
      <?php if ($edit['id']): ?><a class="btn btn-dark" href="departments.php">Cancel</a><?php endif; ?>
      <button class="btn btn-primary" type="submit"><?= $edit['id'] ? 'Update Department' : 'Add Department' ?></button>
    </div>
  </form>

  <div class="table-wrap">
    <table class="timetable-table" style="min-width: 760px;">
      <thead><tr><th>Name</th><th>Code</th><th>HOD</th><th>Color</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($departments as $department): ?>
          <tr>
            <td><?= htmlspecialchars($department['name']) ?></td>
            <td><?= htmlspecialchars($department['code']) ?></td>
            <td><?= htmlspecialchars($department['hod_name']) ?></td>
            <td><span style="display:inline-block;width:24px;height:24px;border-radius:999px;background:<?= htmlspecialchars($department['color_code']) ?>"></span></td>
            <td class="actions">
              <a class="btn btn-dark" href="departments.php?edit=<?= htmlspecialchars((string)$department['id']) ?>">Edit</a>
              <form method="post" style="display:inline;" onsubmit="return confirm('Delete this department?')">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= htmlspecialchars((string)$department['id']) ?>">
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
