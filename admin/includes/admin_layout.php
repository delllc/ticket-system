<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
// admin/includes/admin_layout.php — общий шаблон админ-панели (шапка + меню)

// подключаем функции авторизации (на два уровня вверх от текущей папки)
require_once dirname(__DIR__, 2) . '/includes/auth.php';
// доступ только администраторам — иначе редирект
requireAdmin();
$currentUser = getCurrentUser(); // данные текущего администратора (array)

// имя текущего скрипта без .php — для подсветки активного пункта меню (string)
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

/**
 * Печатает пункт бокового меню админ-панели с подсветкой активного.
 * Отвечает за: единообразный вывод навигационных ссылок администратора.
 * @param string $href    адрес ссылки
 * @param string $icon    эмодзи-иконка пункта
 * @param string $label   подпись пункта
 * @param string $page    имя страницы, которой соответствует пункт
 * @param string $current имя текущей открытой страницы
 * @return void
 */
function adminNavItem(string $href, string $icon, string $label, string $page, string $current): void {
    $active = ($page === $current) ? ' active' : ''; // CSS-класс активного пункта (string)
    echo "<a href=\"$href\" class=\"nav-item$active\"><span class=\"icon\">$icon</span>$label</a>";
}

// карта «код роли → подпись» (только админские роли) (array<string,string>)
$roleLabels = ['admin' => 'Администратор', 'superadmin' => 'Супер-адм.'];
$roleLabel = $roleLabels[$currentUser['role']] ?? 'Администратор'; // подпись роли для шапки (string)
$initials = mb_strtoupper(mb_substr($currentUser['full_name'], 0, 1)); // буква для аватара (string)
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= APP_NAME ?> Admin — <?= isset($pageTitle) ? sanitize($pageTitle) : 'Панель' ?></title>
  <link rel="stylesheet" href="/ticket-system/assets/css/style.css">
  <style>
    .sidebar-logo .logo-icon { background: #ef4444; }
    .nav-item.active { background: rgba(239,68,68,.12); color: #ef4444; }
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
    <?php adminNavItem('/ticket-system/admin/index.php', '📊', 'Обзор', 'index', $currentPage); ?>
    <?php adminNavItem('/ticket-system/admin/tickets.php', '📋', 'Все заявки', 'tickets', $currentPage); ?>
    <?php if (isSuperAdmin()): ?>
    <div class="nav-section-title" style="margin-top:8px">Супер-Адмін</div>
    <?php adminNavItem('/ticket-system/admin/users.php', '👥', 'Пользователи', 'users', $currentPage); ?>
    <?php adminNavItem('/ticket-system/admin/categories.php', '🏷️', 'Категории', 'categories', $currentPage); ?>
    <?php endif; ?>
    <div class="nav-section-title" style="margin-top:8px">Прочее</div>
    <?php adminNavItem('/ticket-system/index.php', '🏠', 'Пользов. панель', '', $currentPage); ?>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar" style="background:#ef4444"><?= $initials ?></div>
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