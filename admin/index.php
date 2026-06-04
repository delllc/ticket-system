<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
$pageTitle = 'Обзор'; // заголовок страницы (string)
// подключаем шаблон админ-панели (проверка прав админа + $currentUser)
require_once __DIR__ . '/includes/admin_layout.php';
$db = getDB(); // соединение с БД (PDO)

// --- Общая статистика по всем заявкам системы ---
$statsRow = $db->query("
    SELECT
        COUNT(*) as total,
        SUM(status='open') as open,
        SUM(status='in_progress') as in_progress,
        SUM(status='resolved') as resolved,
        SUM(status='closed') as closed,
        SUM(priority='critical') as critical
    FROM tickets
")->fetch(); // строка со сводными счётчиками (array)

$userCount  = $db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();                 // число обычных пользователей (string|int)
$adminCount = $db->query("SELECT COUNT(*) FROM users WHERE role IN('admin','superadmin')")->fetchColumn(); // число администраторов (string|int)

// --- Последние 8 заявок (всех пользователей) для таблицы обзора ---
$recent = $db->query("
    SELECT t.*, c.name as cat_name, u.full_name as author_name
    FROM tickets t
    LEFT JOIN categories c ON c.id = t.category_id
    LEFT JOIN users u ON u.id = t.user_id
    ORDER BY t.created_at DESC LIMIT 8
")->fetchAll(); // массив последних заявок (array)

// словари «код → подпись» для статусов и приоритетов (array<string,string>)
$statusLabels = ['open'=>'Открыта','in_progress'=>'В работе','resolved'=>'Решена','closed'=>'Закрыта'];
$prioLabels   = ['low'=>'Низкий','medium'=>'Средний','high'=>'Высокий','critical'=>'Критический'];
?>
<div class="topbar">
  <div>
    <h1 class="page-title">Панель администратора</h1>
    <div class="page-subtitle">Обзор системы в реальном времени</div>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon">📋</div>
    <div class="stat-value"><?= $statsRow['total'] ?></div>
    <div class="stat-label">Всего заявок</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">🔵</div>
    <div class="stat-value" style="color:var(--status-open)"><?= $statsRow['open'] ?></div>
    <div class="stat-label">Открытых</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">🟡</div>
    <div class="stat-value" style="color:var(--status-in_progress)"><?= $statsRow['in_progress'] ?></div>
    <div class="stat-label">В работе</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">✅</div>
    <div class="stat-value" style="color:var(--status-resolved)"><?= $statsRow['resolved'] ?></div>
    <div class="stat-label">Решено</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">🔴</div>
    <div class="stat-value" style="color:var(--prio-critical)"><?= $statsRow['critical'] ?></div>
    <div class="stat-label">Критических</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">👥</div>
    <div class="stat-value"><?= $userCount ?></div>
    <div class="stat-label">Пользователей</div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Последние заявки</h2>
    <a href="tickets.php" class="btn btn-secondary btn-sm">Все заявки →</a>
  </div>
  <?php if (empty($recent)): ?>
    <div class="empty-state"><div class="empty-icon">📭</div><h3>Заявок нет</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Тема</th><th>Автор</th><th>Категория</th>
          <th>Приоритет</th><th>Статус</th><th>Дата</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($recent as $t): ?>
          <tr>
            <td style="color:var(--text-muted)">#<?= $t['id'] ?></td>
            <td><?= sanitize($t['title']) ?></td>
            <td><?= sanitize($t['author_name']) ?></td>
            <td><?= sanitize($t['cat_name'] ?? '—') ?></td>
            <td><span class="badge badge-<?= $t['priority'] ?>"><?= $prioLabels[$t['priority']] ?></span></td>
            <td><span class="badge badge-<?= $t['status'] ?>"><?= $statusLabels[$t['status']] ?></span></td>
            <td style="color:var(--text-muted);font-size:13px"><?= date('d.m.Y', strtotime($t['created_at'])) ?></td>
            <td>
              <a href="ticket_edit.php?id=<?= $t['id'] ?>" class="btn btn-secondary btn-sm">Открыть</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

</main></div>
</body>
</html>