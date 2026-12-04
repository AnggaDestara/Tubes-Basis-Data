<?php
require_once __DIR__ . '/functions.php';
$flash = flash();
$u = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Beranda') ?> - NEXORA</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>
<nav class="nav">
  <a class="brand" href="<?= BASE_URL ?>/index.php">NEXORA<small>Event Management System</small></a>
  <div class="links">
    <a href="<?= BASE_URL ?>/index.php">Event</a>
    <?php if ($u): ?>
      <?php if ($u['role'] === 'admin'): ?>
        <a href="<?= BASE_URL ?>/admin/index.php">Dashboard Admin</a>
      <?php elseif ($u['role'] === 'juri'): ?>
        <a href="<?= BASE_URL ?>/juri/index.php">Penilaian</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/tiket_saya.php">Tiket Saya</a>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/logout.php">Logout (<?= e($u['nama']) ?>)</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/login.php">Login</a>
      <a href="<?= BASE_URL ?>/register.php">Daftar</a>
    <?php endif; ?>
  </div>
</nav>
<main class="container">
<?php if ($flash): ?>
  <div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
<?php endif; ?>
