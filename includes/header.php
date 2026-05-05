<?php
require_once __DIR__ . '/../auth.php';
start_secure_session();
$user = current_user();
$pageTitle = $pageTitle ?? 'University Timetable Management System';
$isAdmin = (($user['role'] ?? '') === 'admin');

$navigation = [
  ['label' => 'Home', 'href' => 'index.html'],
  ['label' => 'Dashboard', 'href' => 'dashboard.php'],
  ['label' => 'Timetable', 'href' => 'timetable.php'],
  ['label' => 'Print Timetable', 'href' => 'print.php'],
];

if ($isAdmin) {
  $navigation = array_merge($navigation, [
    ['label' => '+ Add Slot', 'href' => 'add_slot.php', 'class' => 'add-slot-link'],
    ['label' => 'Departments', 'href' => 'departments.php'],
    ['label' => 'Teachers', 'href' => 'teachers.php'],
    ['label' => 'Rooms', 'href' => 'rooms.php'],
    ['label' => 'Courses', 'href' => 'courses.php'],
  ]);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <img class="brand-logo brand-logo-sidebar" src="image-1777830526700.png" alt="University of Education logo">
      <div>
        <strong>University</strong>
        <span>Timetable System</span>
      </div>
    </div>
    <nav class="sidebar-nav">
      <?php foreach ($navigation as $item): ?>
        <a href="<?= htmlspecialchars($item['href']) ?>" <?php if (!empty($item['class'])): ?>class="<?= htmlspecialchars($item['class']) ?>"<?php endif; ?>><?= htmlspecialchars($item['label']) ?></a>
      <?php endforeach; ?>
      <?php if (!$isAdmin): ?>
        <a href="public_timetable.php">Public Timetable</a>
      <?php endif; ?>
      <a href="logout.php" class="danger-link">Logout</a>
    </nav>
  </aside>

  <div class="app-main">
    <header class="topbar">
      <div>
        <p class="topbar-kicker">Divison of Science & Technology</p>
        <h1><?= htmlspecialchars($pageTitle) ?></h1>
      </div>
      <div class="topbar-user">
        <span><?= htmlspecialchars($user['name'] ?? 'Guest') ?></span>
        <small><?= htmlspecialchars($user['role'] ?? '') ?></small>
      </div>
    </header>
    <main class="content-wrap">
