<?php
require_once __DIR__ . '/includes/auth_check.php';
require_admin();
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Rooms';
$error = $success = '';
$edit = ['id' => '', 'room_number' => '', 'capacity' => '', 'type' => 'Theory', 'building' => ''];

try {
    $pdo = get_db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf($_POST['csrf'] ?? '')) {
            $error = 'Invalid request.';
        } else {
            $action = $_POST['action'] ?? 'add';
            if ($action === 'delete') {
                $stmt = $pdo->prepare('DELETE FROM rooms WHERE id = :id');
                $stmt->execute([':id' => (int)($_POST['id'] ?? 0)]);
                $success = 'Room deleted.';
            } else {
                $data = [
                    ':room_number' => trim($_POST['room_number'] ?? ''),
                    ':capacity' => (int)($_POST['capacity'] ?? 0),
                    ':type' => trim($_POST['type'] ?? 'Theory'),
                    ':building' => trim($_POST['building'] ?? ''),
                ];
                if ($data[':room_number'] === '' || $data[':building'] === '') {
                    $error = 'Please fill all required fields.';
                } else {
                    if ($action === 'update') {
                        $stmt = $pdo->prepare('UPDATE rooms SET room_number = :room_number, capacity = :capacity, type = :type, building = :building WHERE id = :id');
                        $stmt->execute($data + [':id' => (int)($_POST['id'] ?? 0)]);
                        $success = 'Room updated.';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO rooms (room_number, capacity, type, building) VALUES (:room_number, :capacity, :type, :building)');
                        $stmt->execute($data);
                        $success = 'Room added.';
                    }
                }
            }
        }
    }

    if (!empty($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = :id');
        $stmt->execute([':id' => (int)$_GET['edit']]);
        $row = $stmt->fetch();
        if ($row) $edit = $row;
    }

    $rooms = $pdo->query('SELECT * FROM rooms ORDER BY building, room_number')->fetchAll();
} catch (Throwable $e) {
    $rooms = [];
    $error = $error ?: 'Database connection is not ready yet.';
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="table-card" style="padding:22px; margin-bottom:20px; max-width: 1100px;">
  <div class="board-toolbar"><div><p class="eyebrow">Master Data</p><h2 style="margin:0;color:#14213b;">Rooms</h2></div></div>
  <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert" style="background:rgba(26,115,232,0.08);color:#1a73e8;"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <form method="post" class="auth-form" style="grid-template-columns: repeat(2, minmax(0, 1fr)); display:grid; gap:14px; margin-bottom:20px;">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= htmlspecialchars((string)$edit['id']) ?>">
    <input type="hidden" name="action" value="<?= $edit['id'] ? 'update' : 'add' ?>">
    <label><span>Room Number</span><input name="room_number" value="<?= htmlspecialchars($edit['room_number']) ?>" required></label>
    <label><span>Capacity</span><input type="number" name="capacity" value="<?= htmlspecialchars((string)$edit['capacity']) ?>" min="0"></label>
    <label><span>Type</span>
      <select name="type">
        <?php foreach (['Theory','Lab','Seminar'] as $type): ?>
          <option <?= ($edit['type'] ?? '') === $type ? 'selected' : '' ?>><?= htmlspecialchars($type) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><span>Building</span><input name="building" value="<?= htmlspecialchars($edit['building']) ?>" required></label>
    <div style="grid-column:1/-1;display:flex;justify-content:flex-end;gap:10px;">
      <?php if ($edit['id']): ?><a class="btn btn-dark" href="rooms.php">Cancel</a><?php endif; ?>
      <button class="btn btn-primary" type="submit"><?= $edit['id'] ? 'Update Room' : 'Add Room' ?></button>
    </div>
  </form>
  <div class="table-wrap">
    <table class="timetable-table" style="min-width: 860px;">
      <thead><tr><th>Room</th><th>Capacity</th><th>Type</th><th>Building</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rooms as $room): ?>
          <tr>
            <td><?= htmlspecialchars($room['room_number']) ?></td>
            <td><?= htmlspecialchars((string)$room['capacity']) ?></td>
            <td><?= htmlspecialchars($room['type']) ?></td>
            <td><?= htmlspecialchars($room['building']) ?></td>
            <td class="actions">
              <a class="btn btn-dark" href="room_availability.php?id=<?= htmlspecialchars((string)$room['id']) ?>">Availability</a>
              <a class="btn btn-dark" href="rooms.php?edit=<?= htmlspecialchars((string)$room['id']) ?>">Edit</a>
              <form method="post" style="display:inline;" onsubmit="return confirm('Delete this room?')">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= htmlspecialchars((string)$room['id']) ?>">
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
