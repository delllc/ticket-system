<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireAdmin();
$currentUser = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$initials    = mb_strtoupper(mb_substr($currentUser['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= APP_NAME ?> Admin — <?= isset($pageTitle) ? sanitize($pageTitle) : 'Панель' ?></title>
  <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
  <style>
    .sidebar-logo .logo-icon { background:#ef4444; }
    .nav-item.active { background:rgba(239,68,68,.12); color:#ef4444; }
  </style>
</head>
<body>
<div class="wrapper">
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">⚙️</div>
    <div class="logo-text">Admin Panel</div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section-title">Управление</div>
    <?php
    $nav = [
        ['index.php',        '📊', 'Обзор'],
        ['tickets.php',      '📋', 'Все заявки'],
        ['users.php',        '👥', 'Пользователи'],
        ['user_create.php',  '➕', 'Создать пользователя'],
        ['categories.php',   '🏷️', 'Категории'],
    ];
    foreach ($nav as [$file, $icon, $label]):
        $p = basename($file, '.php');
        $active = $p === $currentPage ? ' active' : '';
    ?>
      <a href="<?= BASE ?>/admin/<?= $file ?>" class="nav-item<?= $active ?>">
        <span class="icon"><?= $icon ?></span><?= $label ?>
      </a>
    <?php endforeach; ?>
    <div class="nav-section-title" style="margin-top:8px">Прочее</div>
    <a href="<?= BASE ?>/index.php" class="nav-item">
      <span class="icon">🏠</span>Панель пользователя
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar" style="background:#ef4444"><?= $initials ?></div>
      <div>
        <div class="user-name"><?= sanitize($currentUser['username']) ?></div>
        <div class="user-role">Администратор</div>
      </div>
    </div>
    <a href="<?= BASE ?>/logout.php" class="nav-item" style="margin-top:8px;color:var(--danger)">
      <span class="icon">🚪</span>Выйти
    </a>
  </div>
</aside>
<main class="main-content">
