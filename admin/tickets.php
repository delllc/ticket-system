<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
$pageTitle = 'Все заявки'; // заголовок страницы (string)
// подключаем шаблон админ-панели (проверка прав админа + $currentUser)
require_once __DIR__ . '/includes/admin_layout.php';
$db = getDB(); // соединение с БД (PDO)

// --- Параметры фильтрации из строки запроса ---
$status   = $_GET['status']   ?? '';        // фильтр по статусу (string)
$priority = $_GET['priority'] ?? '';        // фильтр по приоритету (string)
$search   = trim($_GET['search'] ?? '');    // поисковая строка (string)
$user_id  = (int)($_GET['user_id'] ?? 0);   // фильтр по автору заявки (int)

// 1=1 — нейтральное стартовое условие, чтобы удобно добавлять AND-фильтры
$where  = ['1=1'];   // части условия WHERE (array<string>)
$params = [];        // значения для подстановки (array)

if ($status && in_array($status, ['open','in_progress','resolved','closed'])) { // валидный статус
    $where[] = 't.status = ?'; $params[] = $status;
}
if ($priority && in_array($priority, ['low','medium','high','critical'])) { // валидный приоритет
    $where[] = 't.priority = ?'; $params[] = $priority;
}
if ($search) { // поиск по теме и описанию
    $where[] = '(t.title LIKE ? OR t.description LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%";
}
if ($user_id) { // фильтр по конкретному автору
    $where[] = 't.user_id = ?'; $params[] = $user_id;
}

$whereSQL = implode(' AND ', $where); // собранное условие WHERE (string)
// выборка заявок с категорией, автором и исполнителем;
// сортировка: сначала по важности приоритета, затем по дате создания
$stmt = $db->prepare("
    SELECT t.*, c.name as cat_name,
           u.full_name as author_name,
           a.full_name as assigned_name
    FROM tickets t
    LEFT JOIN categories c ON c.id = t.category_id
    LEFT JOIN users u ON u.id = t.user_id
    LEFT JOIN users a ON a.id = t.assigned_to
    WHERE $whereSQL
    ORDER BY
        CASE t.priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END,
        t.created_at DESC
");
$stmt->execute($params);
$tickets = $stmt->fetchAll(); // список заявок для таблицы (array)

// словари «код → подпись» для статусов и приоритетов (array<string,string>)
$statusLabels = ['open'=>'Открыта','in_progress'=>'В работе','resolved'=>'Решена','closed'=>'Закрыта'];
$prioLabels   = ['low'=>'Низкий','medium'=>'Средний','high'=>'Высокий','critical'=>'Критический'];
?>
<div class="topbar">
  <div>
    <h1 class="page-title">Все заявки</h1>
    <div class="page-subtitle">Найдено: <?= count($tickets) ?></div>
  </div>
</div>

<form method="GET" class="filter-bar">
  <input class="form-control" name="search" placeholder="🔍 Поиск..." value="<?= sanitize($search) ?>">
  <select class="form-control" name="status">
    <option value="">Все статусы</option>
    <?php foreach ($statusLabels as $k=>$v): ?>
      <option value="<?= $k ?>" <?= $status===$k?'selected':'' ?>><?= $v ?></option>
    <?php endforeach; ?>
  </select>
  <select class="form-control" name="priority">
    <option value="">Все приоритеты</option>
    <?php foreach ($prioLabels as $k=>$v): ?>
      <option value="<?= $k ?>" <?= $priority===$k?'selected':'' ?>><?= $v ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-secondary">Применить</button>
  <?php if ($status || $priority || $search || $user_id): ?>
    <a href="tickets.php" class="btn btn-secondary">✕ Сбросить</a>
  <?php endif; ?>
</form>

<div class="card">
  <?php if (empty($tickets)): ?>
    <div class="empty-state"><div class="empty-icon">📭</div><h3>Заявки не найдены</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Тема</th><th>Автор</th><th>Назначено</th>
          <th>Приоритет</th><th>Статус</th><th>Создана</th><th>Действия</th>
        </tr></thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
          <tr>
            <td style="color:var(--text-muted)">#<?= $t['id'] ?></td>
            <td>
              <a href="ticket_edit.php?id=<?= $t['id'] ?>" style="color:var(--text);font-weight:500">
                <?= sanitize($t['title']) ?>
              </a>
            </td>
            <td>
              <a href="tickets.php?user_id=<?= $t['user_id'] ?>" style="font-size:13px;color:var(--text-muted)">
                <?= sanitize($t['author_name']) ?>
              </a>
            </td>
            <td style="font-size:13px;color:var(--text-muted)"><?= sanitize($t['assigned_name'] ?? '—') ?></td>
            <td><span class="badge badge-<?= $t['priority'] ?>"><?= $prioLabels[$t['priority']] ?></span></td>
            <td><span class="badge badge-<?= $t['status'] ?>"><?= $statusLabels[$t['status']] ?></span></td>
            <td style="color:var(--text-muted);font-size:13px"><?= date('d.m.Y H:i', strtotime($t['created_at'])) ?></td>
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