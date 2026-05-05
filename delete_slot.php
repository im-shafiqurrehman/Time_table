<?php
require_once __DIR__ . '/includes/auth_check.php';
require_admin();
require_once __DIR__ . '/config/db.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

try {
    $pdo = get_db();
    if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM timetable_slots WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
} catch (Throwable $e) {
    // fall through to redirect
}

header('Location: timetable.php');
exit;
