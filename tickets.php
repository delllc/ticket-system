<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
$pageTitle = 'Мои заявки'; // заголовок страницы (string)
// подключаем общий шаблон (проверка входа + $currentUser)
require_once __DIR__ . '/includes/layout.php';
$db = getDB(); // соединение с БД (PDO)

// --- Параметры фильтрации из строки запроса ---
$status   = $_GET['status']   ?? '';        // фильтр по статусу (string)
$priority = $_GET['priority'] ?? '';        // фильтр по приоритету (string)
$search   = trim($_GET['search'] ?? '');    // поисковая строка (string)

// базовое условие: показываем только заявки текущего пользователя
$where = ['t.user_id = ?'];          // части условия WHERE (array<string>)
$params = [$currentUser['id']];      // значения для подстановки в запрос (array)

if ($status && in_array($status, ['open','in_progress','resolved','closed'])) { // валидный статус
    $where[] = 't.status = ?';
    $params[] = $status;
}
if ($priority && in_array($priority, ['low','medium','high','critical'])) { // валидный приоритет
    $where[] = 't.priority = ?';
    $params[] = $priority;
}
if ($search) { // поиск по теме и описанию
    $where[] = '(t.title LIKE ? OR t.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereSQL = implode(' AND ', $where); // собранное условие WHERE (string)
// выборка отфильтрованных заявок с названием категории
$stmt = $db->prepare("
    SELECT t.*, c.name as cat_name
    FROM tickets t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE $whereSQL
    ORDER BY t.created_at DESC
");
$stmt->execute($params);
$tickets = $stmt->fetchAll(); // список заявок для таблицы (array)

// словари «код → подпись» для статусов и приоритетов (array<string,string>)
$statusLabels = ['open'=>'Открыта','in_progress'=>'В работе','resolved'=>'Решена','closed'=>'Закрыта'];
$prioLabels   = ['low'=>'Низкий','medium'=>'Средний','high'=>'Высокий','critical'=>'Критический'];
?>
<div class="topbar">
  <div>
    <h1 class="page-title">Мои заявки</h1>
    <div class="page-subtitle">Найдено заявок: <?= count($tickets) ?></div>
  </div>
  <a href="create_ticket.php" class="btn btn-primary">✏️ Создать заявку</a>
</div>

<form method="GET" class="filter-bar">
  <input class="form-control" name="search" placeholder="🔍 Поиск..." value="<?= sanitize($search) ?>">
  <select class="form-control" name="status">
    <option value="">Все статусы</option>
    <?php foreach ($statusLabels as $k => $v): ?>
      <option value="<?= $k ?>" <?= $status===$k?'selected':'' ?>><?= $v ?></option>
    <?php endforeach; ?>
  </select>
  <select class="form-control" name="priority">
    <option value="">Все приоритеты</option>
    <?php foreach ($prioLabels as $k => $v): ?>
      <option value="<?= $k ?>" <?= $priority===$k?'selected':'' ?>><?= $v ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-secondary">Применить</button>
  <?php if ($status || $priority || $search): ?>
    <a href="tickets.php" class="btn btn-secondary">✕ Сбросить</a>
  <?php endif; ?>
</form>

<div class="card">
  <?php if (empty($tickets)): ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <h3>Заявки не найдены</h3>
      <p>Попробуйте изменить фильтры или создайте новую заявку</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Тема</th><th>Категория</th>
          <th>Приоритет</th><th>Статус</th><th>Создана</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
          <tr>
            <td style="color:var(--text-muted)">#<?= $t['id'] ?></td>
            <td>
              <a href="ticket_detail.php?id=<?= $t['id'] ?>" style="color:var(--text);font-weight:500">
                <?= sanitize($t['title']) ?>
              </a>
            </td>
            <td><span style="color:var(--text-muted)"><?= sanitize($t['cat_name'] ?? '—') ?></span></td>
            <td><span class="badge badge-<?= $t['priority'] ?>"><?= $prioLabels[$t['priority']] ?></span></td>
            <td><span class="badge badge-<?= $t['status'] ?>"><?= $statusLabels[$t['status']] ?></span></td>
            <td style="color:var(--text-muted);font-size:13px">
              <?= date('d.m.Y H:i', strtotime($t['created_at'])) ?>
            </td>
            <td>
              <a href="ticket_detail.php?id=<?= $t['id'] ?>" class="btn btn-secondary btn-sm">Открыть</a>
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