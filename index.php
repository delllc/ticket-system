<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
$pageTitle = 'Главная'; // заголовок вкладки, используется в шаблоне (string)
// подключаем общий шаблон: он же проверяет авторизацию и задаёт $currentUser
require_once __DIR__ . '/includes/layout.php';
$db = getDB(); // соединение с БД (PDO)

// --- Сводная статистика по заявкам текущего пользователя ---
$stats = $db->prepare("
    SELECT
        COUNT(*) as total,
        SUM(status='open') as open,
        SUM(status='in_progress') as in_progress,
        SUM(status='resolved') as resolved
    FROM tickets WHERE user_id = ?
");
$stats->execute([$currentUser['id']]);
$s = $stats->fetch(); // строка со счётчиками total/open/in_progress/resolved (array)

// --- Последние 5 заявок пользователя для таблицы на главной ---
$recent = $db->prepare("
    SELECT t.*, c.name as cat_name
    FROM tickets t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = ?
    ORDER BY t.created_at DESC LIMIT 5
");
$recent->execute([$currentUser['id']]);
$recentTickets = $recent->fetchAll(); // массив последних заявок (array)

// словари «код → подпись» для статусов и приоритетов (array<string,string>)
$statusLabels = ['open'=>'Открыта','in_progress'=>'В работе','resolved'=>'Решена','closed'=>'Закрыта'];
$prioLabels = ['low'=>'Низкий','medium'=>'Средний','high'=>'Высокий','critical'=>'Критический'];
?>
<div class="topbar">
  <div>
    <h1 class="page-title">Привет, <?= sanitize($currentUser['full_name']) ?> 👋</h1>
    <div class="page-subtitle">Обзор ваших заявок</div>
  </div>
  <a href="create_ticket.php" class="btn btn-primary">✏️ Создать заявку</a>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon">📋</div>
    <div class="stat-value"><?= $s['total'] ?></div>
    <div class="stat-label">Всего заявок</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">🔵</div>
    <div class="stat-value" style="color:var(--status-open)"><?= $s['open'] ?></div>
    <div class="stat-label">Открытых</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">🟡</div>
    <div class="stat-value" style="color:var(--status-in_progress)"><?= $s['in_progress'] ?></div>
    <div class="stat-label">В работе</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">✅</div>
    <div class="stat-value" style="color:var(--status-resolved)"><?= $s['resolved'] ?></div>
    <div class="stat-label">Решено</div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Последние заявки</h2>
    <a href="tickets.php" class="btn btn-secondary btn-sm">Все заявки →</a>
  </div>
  <?php if (empty($recentTickets)): ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <h3>Заявок нет</h3>
      <p>Создайте первую заявку, чтобы начать работу</p>
      <a href="create_ticket.php" class="btn btn-primary" style="margin-top:16px">Создать заявку</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Тема</th><th>Категория</th><th>Приоритет</th><th>Статус</th><th>Дата</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($recentTickets as $t): ?>
          <tr>
            <td style="color:var(--text-muted)">#<?= $t['id'] ?></td>
            <td><?= sanitize($t['title']) ?></td>
            <td><?= sanitize($t['cat_name'] ?? '—') ?></td>
            <td><span class="badge badge-<?= $t['priority'] ?>"><?= $prioLabels[$t['priority']] ?></span></td>
            <td><span class="badge badge-<?= $t['status'] ?>"><?= $statusLabels[$t['status']] ?></span></td>
            <td style="color:var(--text-muted);font-size:13px"><?= date('d.m.Y', strtotime($t['created_at'])) ?></td>
            <td><a href="ticket_detail.php?id=<?= $t['id'] ?>" class="btn btn-secondary btn-sm">Открыть</a></td>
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