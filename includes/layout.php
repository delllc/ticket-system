<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$currentUser = getCurrentUser();
if (!$currentUser) { logoutUser(); header('Location: '.BASE.'/login.php'); exit; }
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$initials    = mb_strtoupper(mb_substr($currentUser['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= APP_NAME ?> — <?= isset($pageTitle) ? sanitize($pageTitle) : 'Панель' ?></title>
  <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>
<body>
<div class="wrapper">
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">🎫</div>
    <div class="logo-text"><?= APP_NAME ?></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section-title">Навигация</div>
    <?php
    $nav = [
        ['index.php',         '🏠', 'Главная'],
        ['tickets.php',       '📋', 'Мои заявки'],
        ['create_ticket.php', '✏️', 'Создать заявку'],
    ];
    foreach ($nav as [$file, $icon, $label]):
        $p = basename($file, '.php');
        $active = $p === $currentPage ? ' active' : '';
    ?>
      <a href="<?= BASE ?>/<?= $file ?>" class="nav-item<?= $active ?>">
        <span class="icon"><?= $icon ?></span><?= $label ?>
      </a>
    <?php endforeach; ?>
    <?php if (isAdmin()): ?>
      <div class="nav-section-title" style="margin-top:8px">Администратор</div>
      <a href="<?= BASE ?>/admin/index.php" class="nav-item">
        <span class="icon">⚙️</span>Панель админа
      </a>
    <?php endif; ?>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= $initials ?></div>
      <div>
        <div class="user-name"><?= sanitize($currentUser['username']) ?></div>
        <div class="user-role"><?= $currentUser['role'] === 'admin' ? 'Администратор' : 'Пользователь' ?></div>
      </div>
    </div>
    <a href="<?= BASE ?>/logout.php" class="nav-item" style="margin-top:8px;color:var(--danger)">
      <span class="icon">🚪</span>Выйти
    </a>
  </div>
</aside>
<main class="main-content">
