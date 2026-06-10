<?php
// admin/tickets.php
// Страница вывода всех заявок системы для администратора.
// Поддерживает: быстрые кнопки-фильтры по статусу, поиск по тексту,
// фильтр по приоритету и по конкретному пользователю.

$pageTitle = 'Все заявки';
require_once __DIR__ . '/includes/admin_layout.php'; // подключает шаблон + requireAdmin()
$db = getDB(); // PDO — соединение с базой данных

// ─── Получение параметров фильтрации из GET ──────────────────────────────────

$status   = $_GET['status']   ?? '';           // string — фильтр по статусу; '' = все
$priority = $_GET['priority'] ?? '';           // string — фильтр по приоритету; '' = все
$search   = trim($_GET['search'] ?? '');       // string — поисковый запрос; trim убирает пробелы
$user_id  = (int)($_GET['user_id'] ?? 0);     // int    — фильтр по автору; 0 = все

// ─── Динамическое построение WHERE-условия ───────────────────────────────────
// Используем массив условий + массив параметров, чтобы безопасно собрать запрос.
// '1=1' — всегда истинное условие-заглушка, к которому добавляем AND

$where  = ['1=1']; // array<string> — части WHERE, объединяются через AND
$params = [];      // array<mixed>  — параметры для prepared statement в том же порядке

if ($status && in_array($status, ['open', 'in_progress', 'resolved', 'closed'])) {
    // Проверяем что значение из whitelist — защита даже без prepared statements
    $where[]  = 't.status = ?';
    $params[] = $status; // string
}
if ($priority && in_array($priority, ['low', 'medium', 'high', 'critical'])) {
    $where[]  = 't.priority = ?';
    $params[] = $priority; // string
}
if ($search !== '') {
    // LIKE поиск по теме И описанию — достаточно совпадения в одном поле
    $where[]  = '(t.title LIKE ? OR t.description LIKE ?)';
    $params[] = "%$search%"; // % с обеих сторон = поиск вхождения подстроки
    $params[] = "%$search%"; // дважды — для обоих плейсхолдеров
}
if ($user_id > 0) {
    $where[]  = 't.user_id = ?';
    $params[] = $user_id; // int
}

// implode() соединяет все условия через ' AND '
$whereSQL = implode(' AND ', $where); // string — готовая часть SQL: "1=1 AND t.status = ? AND ..."

$stmt = $db->prepare("
    SELECT t.*,
           c.name     AS cat_name,       -- название категории
           u.full_name AS author_name,   -- имя автора заявки
           a.full_name AS assigned_name  -- имя назначенного сотрудника (может быть NULL)
    FROM tickets t
    LEFT JOIN categories c ON c.id = t.category_id  -- LEFT JOIN: заявка без категории тоже попадёт
    LEFT JOIN users u      ON u.id = t.user_id
    LEFT JOIN users a      ON a.id = t.assigned_to
    WHERE $whereSQL
    ORDER BY
        -- Критические и высокие заявки сортируются выше
        CASE t.priority
            WHEN 'critical' THEN 1
            WHEN 'high'     THEN 2
            WHEN 'medium'   THEN 3
            ELSE                 4
        END,
        t.created_at DESC  -- при одинаковом приоритете — сначала новые
");
$stmt->execute($params);
$tickets = $stmt->fetchAll(); // array<array> — все найденные заявки

// ─── Счётчики по статусам для кнопок быстрого фильтра ────────────────────────
// Считаем все заявки в разбивке по статусам одним запросом — эффективнее N отдельных COUNT(*)
$countsRaw = $db->query("
    SELECT status, COUNT(*) AS cnt
    FROM tickets
    GROUP BY status
")->fetchAll();

// Преобразуем массив строк [{status:'open',cnt:5}, ...] в плоский словарь ['open'=>5, ...]
// array<string,int> — ключ: статус, значение: количество
$counts = [];
foreach ($countsRaw as $row) {
    $counts[$row['status']] = (int)$row['cnt'];
}
$counts[''] = array_sum($counts); // '' = "все статусы" — сумма всех счётчиков

// ─── Словари для отображения ─────────────────────────────────────────────────

// array<string,string>
$statusLabels = [
    'open'        => 'Открыта',
    'in_progress' => 'В работе',
    'resolved'    => 'Решена',
    'closed'      => 'Закрыта',
];
// array<string,string>
$prioLabels = [
    'low'      => 'Низкий',
    'medium'   => 'Средний',
    'high'     => 'Высокий',
    'critical' => 'Критический',
];
?>

<div class="topbar">
  <div>
    <h1 class="page-title">Все заявки</h1>
    <div class="page-subtitle">Найдено: <?= count($tickets) ?></div>
  </div>
</div>

<!-- ─── БЫСТРЫЕ КНОПКИ-ФИЛЬТРЫ ПО СТАТУСУ (пункт 5) ─────────────────────── -->
<!-- Ряд кнопок над таблицей: «Все», «Открыта», «В работе», «Решена», «Закрыта» -->
<!-- При клике применяется фильтр ?status=...; активная кнопка подсвечивается    -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">

  <?php
  // Конфигурация кнопок быстрого фильтра: [value, emoji, label, accent-color]
  // array<array{string,string,string,string}>
  $quickFilters = [
      ['' ,         '📋', 'Все',      'var(--accent)'],
      ['open',      '🔵', 'Открытые', 'var(--status-open)'],
      ['in_progress','🟡', 'В работе', 'var(--status-in_progress)'],
      ['resolved',  '✅', 'Решённые', 'var(--status-resolved)'],
      ['closed',    '⬛', 'Закрытые', 'var(--status-closed)'],
  ];

  foreach ($quickFilters as [$val, $emoji, $label, $color]):
      $isActive = ($status === $val); // bool — это текущий активный фильтр?
      $cnt      = $counts[$val] ?? 0; // int   — количество заявок с этим статусом

      // Сохраняем остальные GET-параметры чтобы не сбрасывать поиск при клике на статус
      $params_q = http_build_query(array_filter([
          'status'   => $val,
          'priority' => $priority,
          'search'   => $search,
          'user_id'  => $user_id ?: '',
      ]));

      // Активная кнопка: залитый фон цвета статуса; неактивная: прозрачный фон + цветная рамка
      $btnStyle = $isActive
          ? "background:{$color};color:#fff;border-color:{$color}"         // активное состояние
          : "background:transparent;color:{$color};border-color:{$color}"; // неактивное
  ?>
    <a href="?<?= $params_q ?>"
       style="
         display:inline-flex;align-items:center;gap:6px;
         padding:7px 14px;border-radius:20px;
         border:1.5px solid;font-size:13px;font-weight:600;
         text-decoration:none;transition:all .15s;
         <?= $btnStyle ?>
       ">
      <?= $emoji ?> <?= $label ?>
      <!-- Счётчик заявок в маленьком кружке рядом с названием -->
      <span style="
        background:rgba(255,255,255,.2);
        padding:1px 7px;border-radius:10px;
        font-size:11px;font-weight:700
      "><?= $cnt ?></span>
    </a>
  <?php endforeach; ?>

</div>

<!-- ─── ФОРМА РАСШИРЕННОГО ПОИСКА И ФИЛЬТРОВ ─────────────────────────────── -->
<form method="GET" class="filter-bar">

  <!-- Текстовый поиск по теме и описанию заявки -->
  <input class="form-control" name="search"
         placeholder="🔍 Поиск по теме и описанию..."
         value="<?= sanitize($search) ?>">

  <!-- Фильтр по статусу — дублирует кнопки выше, для точной фильтрации через форму -->
  <select class="form-control" name="status">
    <option value="">Все статусы</option>
    <?php foreach ($statusLabels as $k => $v): ?>
      <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
    <?php endforeach; ?>
  </select>

  <!-- Фильтр по приоритету -->
  <select class="form-control" name="priority">
    <option value="">Все приоритеты</option>
    <?php foreach ($prioLabels as $k => $v): ?>
      <option value="<?= $k ?>" <?= $priority === $k ? 'selected' : '' ?>><?= $v ?></option>
    <?php endforeach; ?>
  </select>

  <button type="submit" class="btn btn-secondary">Применить</button>

  <!-- Кнопка сброса всех фильтров — показываем только если хоть один фильтр активен -->
  <?php if ($status || $priority || $search || $user_id): ?>
    <a href="tickets.php" class="btn btn-secondary">✕ Сбросить</a>
  <?php endif; ?>

</form>

<!-- ─── ТАБЛИЦА ЗАЯВОК ────────────────────────────────────────────────────── -->
<div class="card">
  <?php if (empty($tickets)): ?>
    <!-- Пустое состояние: заявок нет или фильтр ничего не нашёл -->
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <h3>Заявки не найдены</h3>
      <p>Попробуйте изменить параметры фильтрации</p>
    </div>
  <?php else: ?>
    <div class="table-wrap"><!-- горизонтальный скролл на узких экранах -->
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Тема</th>
            <th>Автор</th>
            <th>Назначено</th>
            <th>Приоритет</th>
            <th>Статус</th>
            <th>Последняя причина</th><!-- новая колонка: причина последней смены статуса -->
            <th>Создана</th>
            <th>Действия</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
          <tr>
            <!-- ID заявки — приглушённый цвет, т.к. вспомогательная информация -->
            <td style="color:var(--text-muted)">#<?= $t['id'] ?></td>

            <!-- Тема — кликабельная ссылка на страницу управления заявкой -->
            <td>
              <a href="ticket_edit.php?id=<?= $t['id'] ?>"
                 style="color:var(--text);font-weight:500">
                <?= sanitize($t['title']) ?>
              </a>
            </td>

            <!-- Автор — клик фильтрует таблицу по этому пользователю -->
            <td>
              <a href="tickets.php?user_id=<?= $t['user_id'] ?>"
                 style="font-size:13px;color:var(--text-muted)">
                <?= sanitize($t['author_name']) ?>
              </a>
            </td>

            <!-- Назначенный сотрудник или прочерк -->
            <td style="font-size:13px;color:var(--text-muted)">
              <?= sanitize($t['assigned_name'] ?? '—') ?>
            </td>

            <!-- Бейдж приоритета: CSS-класс badge-low / badge-medium / badge-high / badge-critical -->
            <td>
              <span class="badge badge-<?= $t['priority'] ?>">
                <?= $prioLabels[$t['priority']] ?>
              </span>
            </td>

            <!-- Бейдж статуса: CSS-класс badge-open / badge-in_progress / badge-resolved / badge-closed -->
            <td>
              <span class="badge badge-<?= $t['status'] ?>">
                <?= $statusLabels[$t['status']] ?>
              </span>
            </td>

            <!-- Причина последней смены статуса (поле status_reason из таблицы tickets) -->
            <td style="font-size:12px;color:var(--text-muted);max-width:160px">
              <?php if (!empty($t['status_reason'])): ?>
                <!-- Обрезаем длинную причину через CSS overflow -->
                <span title="<?= sanitize($t['status_reason']) ?>"
                      style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                  <?= sanitize($t['status_reason']) ?>
                </span>
              <?php else: ?>
                <span style="color:var(--text-dim)">—</span>
              <?php endif; ?>
            </td>

            <!-- Дата создания -->
            <td style="color:var(--text-muted);font-size:13px">
              <?= date('d.m.Y H:i', strtotime($t['created_at'])) ?>
            </td>

            <!-- Кнопка открытия заявки -->
            <td>
              <a href="ticket_edit.php?id=<?= $t['id'] ?>" class="btn btn-secondary btn-sm">
                Открыть
              </a>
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
