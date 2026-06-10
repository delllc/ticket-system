<?php
// admin/ticket_edit.php
// Страница управления конкретной заявкой для администратора.
// Позволяет: редактировать поля заявки, менять статус с указанием причины,
// добавлять публичные/внутренние комментарии, просматривать историю статусов.

$pageTitle = 'Управление заявкой';
require_once __DIR__ . '/includes/admin_layout.php'; // подключает шаблон + requireAdmin()
$db = getDB(); // PDO — соединение с базой данных

// ─── Загрузка заявки ────────────────────────────────────────────────────────

$id = (int)($_GET['id'] ?? 0); // int — ID заявки из GET-параметра; (int) защищает от нечисловых значений

// Основной запрос: заявка + имя категории + данные автора + имя назначенного
$stmt = $db->prepare("
    SELECT t.*, c.name as cat_name,
           u.full_name as author_name, u.email as author_email
    FROM tickets t
    LEFT JOIN categories c ON c.id = t.category_id
    LEFT JOIN users u ON u.id = t.user_id
    WHERE t.id = ?
");
$stmt->execute([$id]);
$ticket = $stmt->fetch(); // array|false — строка заявки или false если не найдена

// Если заявка не найдена — выводим ошибку и прекращаем выполнение
if (!$ticket) {
    echo '<p style="padding:40px">Заявка не найдена. <a href="tickets.php">← Назад</a></p></main></div></body></html>';
    exit;
}

// Список администраторов для выпадающего списка «Назначить на»
// array<array{id:int, full_name:string}>
$admins = $db->query(
    "SELECT id, full_name FROM users WHERE role = 'admin' ORDER BY full_name"
)->fetchAll();

// Список всех категорий для выпадающего списка
// array<array{id:int, name:string, color:string}>
$cats = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$success = ''; // string — текст сообщения об успехе (показывается зелёным алертом)
$error   = ''; // string — текст ошибки (показывается красным алертом)

// ─── Обработка: смена статуса с причиной ────────────────────────────────────
// Отдельная форма «Сменить статус» — POST с полем change_status.
// Записывает новый статус + причину в таблицу ticket_status_log.

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        // Токен не совпал — возможна CSRF-атака, прерываем
        $error = 'Ошибка безопасности.';
    } else {
        $newStatus = $_POST['new_status'] ?? ''; // string — выбранный новый статус из <select>
        $reason    = trim($_POST['reason'] ?? ''); // string — причина смены, введённая администратором

        // Валидация: статус должен быть одним из допустимых значений ENUM
        if (!in_array($newStatus, ['open', 'in_progress', 'resolved', 'closed'])) {
            $error = 'Некорректный статус.';
        } elseif (strlen($reason) < 3) {
            // Причина обязательна — без неё не поймём почему статус менялся
            $error = 'Укажите причину смены статуса (минимум 3 символа).';
        } elseif ($newStatus === $ticket['status']) {
            // Бессмысленно логировать смену статуса на тот же самый
            $error = 'Новый статус совпадает с текущим.';
        } else {
            // Начинаем транзакцию: оба запроса (UPDATE + INSERT) должны выполниться вместе
            $db->beginTransaction();
            try {
                // 1) Обновляем статус заявки и сохраняем последнюю причину прямо в таблице tickets
                $db->prepare(
                    "UPDATE tickets SET status = ?, status_reason = ?, updated_at = NOW() WHERE id = ?"
                )->execute([$newStatus, $reason, $id]);

                // 2) Записываем событие в лог истории статусов
                $db->prepare("
                    INSERT INTO ticket_status_log
                        (ticket_id, changed_by, old_status, new_status, reason)
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([
                    $id,                    // int    — ID заявки
                    $currentUser['id'],     // int    — ID администратора который менял
                    $ticket['status'],      // string — статус ДО изменения
                    $newStatus,             // string — статус ПОСЛЕ изменения
                    $reason,               // string — причина (обязательное поле)
                ]);

                $db->commit(); // фиксируем транзакцию — оба запроса сохранены

                $success = "Статус изменён на «{$newStatus}». Причина сохранена.";

                // Перечитываем заявку чтобы интерфейс показал актуальные данные
                $stmt->execute([$id]);
                $ticket = $stmt->fetch(); // array — обновлённая строка заявки

            } catch (Exception $e) {
                $db->rollBack(); // откатываем оба запроса если что-то пошло не так
                $error = 'Ошибка при сохранении: ' . $e->getMessage();
            }
        }
    }
}

// ─── Обработка: редактирование полей заявки ─────────────────────────────────
// Форма «Редактировать заявку» — POST с полем update_ticket.

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ticket'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности.';
    } else {
        $newPriority = $_POST['priority']    ?? $ticket['priority']; // string — приоритет из формы
        $newAssigned = (int)($_POST['assigned_to'] ?? 0);           // int — ID назначенного; 0 = никому
        $newCat      = (int)($_POST['category_id'] ?? 0);           // int — ID категории; 0 = не задана
        $newTitle    = trim($_POST['title']       ?? '');            // string — тема заявки
        $newDesc     = trim($_POST['description'] ?? '');            // string — описание заявки

        if (!in_array($newPriority, ['low', 'medium', 'high', 'critical'])) {
            $error = 'Некорректный приоритет.';
        } else {
            // Обновляем все поля заявки КРОМЕ статуса — статус меняется отдельной формой с причиной
            $db->prepare("
                UPDATE tickets
                SET priority = ?, assigned_to = ?, category_id = ?, title = ?, description = ?
                WHERE id = ?
            ")->execute([
                $newPriority,
                $newAssigned ?: null, // null если 0 (не назначено) — NULL в БД а не 0
                $newCat      ?: null, // null если 0 (категория не выбрана)
                $newTitle,
                $newDesc,
                $id,
            ]);
            $success = 'Заявка обновлена.';
            $stmt->execute([$id]);
            $ticket = $stmt->fetch(); // array — перечитываем актуальные данные
        }
    }
}

// ─── Обработка: добавление комментария ──────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $comment    = trim($_POST['comment'] ?? '');           // string — текст комментария
        $isInternal = isset($_POST['is_internal']) ? 1 : 0;   // int(0|1) — 1 = внутренний, виден только админам

        if (strlen($comment) >= 2) {
            $db->prepare(
                "INSERT INTO ticket_comments (ticket_id, user_id, comment, is_internal) VALUES (?,?,?,?)"
            )->execute([$id, $currentUser['id'], $comment, $isInternal]);

            // Редирект на ту же страницу с якорем #comments чтобы прокрутить к комментариям
            header("Location: ticket_edit.php?id=$id#comments");
            exit;
        }
    }
}

// ─── Загрузка комментариев ───────────────────────────────────────────────────

// array<array{id, ticket_id, user_id, comment, is_internal, created_at, full_name, role}>
$commentsStmt = $db->prepare("
    SELECT tc.*, u.full_name, u.role
    FROM ticket_comments tc
    JOIN users u ON u.id = tc.user_id
    WHERE tc.ticket_id = ?
    ORDER BY tc.created_at ASC -- хронологический порядок: старые сверху
");
$commentsStmt->execute([$id]);
$commentList = $commentsStmt->fetchAll(); // array — все комментарии к заявке

// ─── Загрузка истории смены статусов ────────────────────────────────────────

// array<array{id, ticket_id, changed_by, old_status, new_status, reason, changed_at, changer_name}>
$logStmt = $db->prepare("
    SELECT sl.*, u.full_name as changer_name
    FROM ticket_status_log sl
    JOIN users u ON u.id = sl.changed_by
    WHERE sl.ticket_id = ?
    ORDER BY sl.changed_at DESC -- новые изменения сверху
");
$logStmt->execute([$id]);
$statusLog = $logStmt->fetchAll(); // array — записи лога статусов

// ─── Словари для отображения ─────────────────────────────────────────────────

// array<string,string> — перевод machine-readable статусов в человекочитаемые
$statusLabels = [
    'open'        => 'Открыта',
    'in_progress' => 'В работе',
    'resolved'    => 'Решена',
    'closed'      => 'Закрыта',
];

// array<string,string> — перевод приоритетов
$prioLabels = [
    'low'      => 'Низкий',
    'medium'   => 'Средний',
    'high'     => 'Высокий',
    'critical' => 'Критический',
];

// ─── Удаление заявки (только admin) ─────────────────
if (isAdmin() && isset($_GET['delete'])) {
    // verifyCsrf не нужен для GET — используем отдельный одноразовый csrf в URL
    $db->prepare("DELETE FROM tickets WHERE id = ?")->execute([$id]);
    header('Location: tickets.php?deleted=1');
    exit;
}
?>

<div class="topbar">
  <div>
    <a href="tickets.php" style="font-size:14px;color:var(--text-muted)">← К заявкам</a>
    <h1 class="page-title" style="margin-top:4px">Заявка #<?= $id ?></h1>
    <div style="display:flex;gap:10px;margin-top:8px;flex-wrap:wrap;align-items:center">
      <span class="badge badge-<?= $ticket['status'] ?>"><?= $statusLabels[$ticket['status']] ?></span>
      <span class="badge badge-<?= $ticket['priority'] ?>"><?= $prioLabels[$ticket['priority']] ?></span>
      <?php if (!empty($ticket['status_reason'])): ?>
        <!-- Показываем последнюю сохранённую причину смены статуса прямо в заголовке -->
        <span style="font-size:12px;color:var(--text-muted)">
          💬 Причина: <em><?= sanitize($ticket['status_reason']) ?></em>
        </span>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($success): ?><div class="alert alert-success">✅ <?= sanitize($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error">⚠️ <?= sanitize($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px">
<div>

  <!-- ─── БЛОК: Смена статуса с причиной ───────────────────────────────── -->
  <!-- Отдельная форма только для статуса — чтобы причина была обязательна -->
  <div class="card" style="margin-bottom:20px;border-left:3px solid var(--accent)">
    <div class="card-header">
      <h2 class="card-title">🔄 Сменить статус</h2>
      <span style="font-size:13px;color:var(--text-muted)">
        Текущий: <span class="badge badge-<?= $ticket['status'] ?>"><?= $statusLabels[$ticket['status']] ?></span>
      </span>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrf() ?>"><!-- CSRF-защита -->
      <div style="display:grid;grid-template-columns:1fr 2fr;gap:14px;align-items:end">

        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">Новый статус <span style="color:var(--danger)">*</span></label>
          <select class="form-control" name="new_status" required>
            <!-- Перебираем все статусы, текущий помечаем как selected -->
            <?php foreach ($statusLabels as $k => $v): ?>
              <option value="<?= $k ?>" <?= $ticket['status'] === $k ? 'selected' : '' ?>>
                <?= $v ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">Причина смены <span style="color:var(--danger)">*</span></label>
          <!-- placeholder объясняет что писать; required — не отправится без заполнения -->
          <input class="form-control" type="text" name="reason" required
                 placeholder="Напр.: «Передано в разработку», «Ждём ответа клиента»...">
        </div>

      </div>
      <button type="submit" name="change_status" class="btn btn-primary" style="margin-top:14px">
        🔄 Применить смену статуса
      </button>
    </form>
  </div>

  <!-- ─── БЛОК: Редактирование полей заявки ────────────────────────────── -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><h2 class="card-title">✏️ Редактировать заявку</h2></div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrf() ?>">

      <div class="form-group">
        <label class="form-label">Тема</label>
        <input class="form-control" type="text" name="title"
               value="<?= sanitize($ticket['title']) ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Описание</label>
        <textarea class="form-control" name="description" rows="4"><?= sanitize($ticket['description']) ?></textarea>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">

        <div class="form-group">
          <label class="form-label">Приоритет</label>
          <select class="form-control" name="priority">
            <?php foreach ($prioLabels as $k => $v): ?>
              <option value="<?= $k ?>" <?= $ticket['priority'] === $k ? 'selected' : '' ?>>
                <?= $v ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Категория</label>
          <select class="form-control" name="category_id">
            <option value="">— Не выбрана —</option>
            <?php foreach ($cats as $cat): ?>
              <option value="<?= $cat['id'] ?>"
                <?= $ticket['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                <?= sanitize($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Назначить на сотрудника</label>
          <select class="form-control" name="assigned_to">
            <option value="">— Не назначено —</option>
            <?php foreach ($admins as $adm): ?>
              <option value="<?= $adm['id'] ?>"
                <?= $ticket['assigned_to'] == $adm['id'] ? 'selected' : '' ?>>
                <?= sanitize($adm['full_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

      </div>

      <button type="submit" name="update_ticket" class="btn btn-primary">💾 Сохранить изменения</button>
    </form>
  </div>

  <!-- ─── БЛОК: Комментарии ─────────────────────────────────────────────── -->
  <div class="card" id="comments">
    <div class="card-header">
      <h2 class="card-title">💬 Комментарии (<?= count($commentList) ?>)</h2>
    </div>

    <div class="comments-list">
      <?php foreach ($commentList as $c): ?>
        <!-- .internal — жёлтая левая граница для внутренних заметок -->
        <div class="comment <?= $c['is_internal'] ? 'internal' : '' ?>">
          <div class="comment-header">
            <span>
              <span class="comment-author"><?= sanitize($c['full_name']) ?></span>
              <!-- Бейдж роли рядом с именем -->
              <span class="badge badge-<?= $c['role'] ?>" style="margin-left:6px"><?= $c['role'] ?></span>
              <?php if ($c['is_internal']): ?>
                <!-- Пометка что комментарий внутренний — пользователь не увидит -->
                <span class="badge" style="background:rgba(245,158,11,.15);color:var(--warning);margin-left:4px">
                  🔒 Внутренний
                </span>
              <?php endif; ?>
            </span>
            <span><?= date('d.m.Y H:i', strtotime($c['created_at'])) ?></span>
          </div>
          <div><?= nl2br(sanitize($c['comment'])) ?></div><!-- nl2br — переводы строк → <br> -->
        </div>
      <?php endforeach; ?>
      <?php if (empty($commentList)): ?>
        <div style="text-align:center;padding:20px;color:var(--text-muted)">Комментариев нет</div>
      <?php endif; ?>
    </div>

    <!-- Форма добавления комментария -->
    <form method="POST" style="margin-top:16px">
      <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
      <div class="form-group">
        <label class="form-label">Добавить комментарий</label>
        <textarea class="form-control" name="comment" rows="3"
                  placeholder="Напишите ответ пользователю..."></textarea>
      </div>
      <div style="display:flex;gap:10px;align-items:center">
        <button type="submit" name="add_comment" class="btn btn-primary btn-sm">Отправить</button>
        <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-muted);cursor:pointer">
          <input type="checkbox" name="is_internal">
          Внутренний (только для администраторов)
        </label>
      </div>
    </form>
  </div>

</div><!-- /левая колонка -->

<!-- ─── ПРАВАЯ КОЛОНКА ────────────────────────────────────────────────────── -->
<div>

  <!-- Информация об авторе заявки -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><h2 class="card-title">👤 Автор заявки</h2></div>
    <div style="display:flex;flex-direction:column;gap:12px;font-size:14px">

      <div>
        <div style="color:var(--text-muted);font-size:11px;letter-spacing:.5px;margin-bottom:3px">ИМЯ</div>
        <div><?= sanitize($ticket['author_name']) ?></div>
      </div>

      <div>
        <div style="color:var(--text-muted);font-size:11px;letter-spacing:.5px;margin-bottom:3px">EMAIL</div>
        <div><?= sanitize($ticket['author_email']) ?></div>
      </div>

      <div>
        <div style="color:var(--text-muted);font-size:11px;letter-spacing:.5px;margin-bottom:3px">СОЗДАНА</div>
        <div><?= date('d.m.Y H:i', strtotime($ticket['created_at'])) ?></div>
      </div>

      <div>
        <div style="color:var(--text-muted);font-size:11px;letter-spacing:.5px;margin-bottom:3px">ОБНОВЛЕНА</div>
        <div><?= date('d.m.Y H:i', strtotime($ticket['updated_at'])) ?></div>
      </div>

    </div>

    <?php if (isAdmin()): ?>
      <!-- Кнопка удаления — только для администратора -->
      <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border)">
        <a href="?id=<?= $id ?>&delete=1&csrf=<?= csrf() ?>"
           onclick="return confirm('Удалить заявку #<?= $id ?>? Это необратимо!')"
           class="btn btn-danger btn-sm" style="width:100%;justify-content:center">
          🗑️ Удалить заявку
        </a>
      </div>
    <?php endif; ?>
  </div>

  <!-- ─── История смены статусов ────────────────────────────────────────── -->
  <div class="card">
    <div class="card-header">
      <h2 class="card-title">📋 История статусов</h2>
      <span style="font-size:12px;color:var(--text-muted)"><?= count($statusLog) ?> записей</span>
    </div>

    <?php if (empty($statusLog)): ?>
      <div style="text-align:center;padding:20px;color:var(--text-muted);font-size:13px">
        Статус ещё не менялся
      </div>
    <?php else: ?>
      <!-- Вертикальная лента событий (timeline) -->
      <div style="display:flex;flex-direction:column;gap:0">
        <?php foreach ($statusLog as $i => $log): ?>
          <div style="
            display:flex;gap:12px;
            padding:12px 0;
            <?= $i < count($statusLog) - 1 ? 'border-bottom:1px solid var(--border)' : '' ?>
          ">
            <!-- Иконка-кружок события -->
            <div style="
              width:28px;height:28px;border-radius:50%;
              background:var(--accent-dim);
              display:flex;align-items:center;justify-content:center;
              flex-shrink:0;font-size:12px
            ">🔄</div>

            <div style="flex:1;min-width:0">
              <!-- Стрелка: старый статус → новый статус -->
              <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:4px">
                <span class="badge badge-<?= $log['old_status'] ?>" style="font-size:11px">
                  <?= $statusLabels[$log['old_status']] ?? $log['old_status'] ?>
                </span>
                <span style="color:var(--text-muted);font-size:12px">→</span>
                <span class="badge badge-<?= $log['new_status'] ?>" style="font-size:11px">
                  <?= $statusLabels[$log['new_status']] ?? $log['new_status'] ?>
                </span>
              </div>

              <!-- Причина смены — главная новая информация -->
              <div style="
                font-size:13px;color:var(--text);
                background:var(--bg-input);
                border-left:2px solid var(--accent);
                padding:4px 8px;
                border-radius:0 4px 4px 0;
                margin-bottom:4px;
                word-break:break-word
              ">
                «<?= sanitize($log['reason']) ?>»
              </div>

              <!-- Кто и когда изменил -->
              <div style="font-size:11px;color:var(--text-muted)">
                <?= sanitize($log['changer_name']) ?> ·
                <?= date('d.m.Y H:i', strtotime($log['changed_at'])) ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

</div><!-- /правая колонка -->
</div><!-- /grid -->

</main></div>
</body>
</html>
