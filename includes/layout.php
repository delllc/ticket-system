<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
// includes/layout.php — общий шаблон (шапка + боковое меню) для страниц пользователя

// подключаем функции авторизации
require_once __DIR__ . '/auth.php';
// страница доступна только вошедшим — иначе редирект на вход
requireLogin();
$currentUser = getCurrentUser(); // данные текущего пользователя (array|null)
// если запись пропала/заблокирована — разлогиниваем и отправляем на вход
if (!$currentUser) { logoutUser(); header('Location: /ticket-system/login.php'); exit; }

// имя текущего скрипта без .php — для подсветки активного пункта меню (string)
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

/**
 * Печатает один пункт бокового меню, помечая его активным на текущей странице.
 * Отвечает за: единообразный вывод навигационных ссылок с подсветкой текущей.
 * @param string $href    адрес ссылки
 * @param string $icon    эмодзи-иконка пункта
 * @param string $label   подпись пункта
 * @param string $page    имя страницы, которой соответствует пункт
 * @param string $current имя текущей открытой страницы
 * @return void
 */
function navItem(string $href, string $icon, string $label, string $page, string $current): void {
    $active = ($page === $current) ? ' active' : ''; // CSS-класс активного пункта (string)
    echo "<a href=\"$href\" class=\"nav-item$active\"><span class=\"icon\">$icon</span>$label</a>";
}

// карта «код роли → человекочитаемое название» (array<string,string>)
$roleLabels = ['user' => 'Пользователь', 'admin' => 'Администратор', 'superadmin' => 'Супер-адм.'];
$roleLabel = $roleLabels[$currentUser['role']] ?? 'Пользователь'; // подпись роли для шапки (string)
$initials = mb_strtoupper(mb_substr($currentUser['full_name'], 0, 1)); // первая буква имени для аватара (string)
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= APP_NAME ?> — <?= isset($pageTitle) ? sanitize($pageTitle) : 'Панель' ?></title>
  <link rel="stylesheet" href="/ticket-system/assets/css/style.css">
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
    <?php navItem('/ticket-system/index.php', '🏠', 'Главная', 'index', $currentPage); ?>
    <?php navItem('/ticket-system/tickets.php', '📋', 'Мои заявки', 'tickets', $currentPage); ?>
    <?php navItem('/ticket-system/create_ticket.php', '✏️', 'Создать заявку', 'create_ticket', $currentPage); ?>
    <?php if (isAdmin()): ?>
    <div class="nav-section-title" style="margin-top:8px">Администрирование</div>
    <?php navItem('/ticket-system/admin/', '⚙️', 'Панель админа', 'index', $currentPage); ?>
    <?php endif; ?>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= $initials ?></div>
      <div>
        <div class="user-name"><?= sanitize($currentUser['username']) ?></div>
        <div class="user-role"><?= $roleLabel ?></div>
      </div>
    </div>
    <a href="/ticket-system/logout.php" class="nav-item" style="margin-top:8px;color:var(--danger)">
      <span class="icon">🚪</span> Выйти
    </a>
  </div>
</aside>
<main class="main-content">