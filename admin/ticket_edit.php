<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
$pageTitle = 'Управление заявкой'; // заголовок страницы (string)
// подключаем шаблон админ-панели (проверка прав админа + $currentUser)
require_once __DIR__ . '/includes/admin_layout.php';
$db = getDB(); // соединение с БД (PDO)

$id = (int)($_GET['id'] ?? 0); // id редактируемой заявки (int)
$ticket = null;                // данные заявки, заполняются ниже (array|null)

// тянем заявку с категорией и данными автора (имя + email)
$stmt = $db->prepare("
    SELECT t.*, c.name as cat_name,
           u.full_name as author_name, u.email as author_email
    FROM tickets t
    LEFT JOIN categories c ON c.id = t.category_id
    LEFT JOIN users u ON u.id = t.user_id
    WHERE t.id = ?
");
$stmt->execute([$id]);
$ticket = $stmt->fetch(); // данные заявки (array|false)

if (!$ticket) { // заявки с таким id нет — показываем сообщение и выходим
    echo '<p style="padding:40px">Заявка не найдена. <a href="tickets.php">← Назад</a></p></main></div></body></html>';
    exit;
}

// списки для выпадающих меню формы: исполнители и категории (array)
$admins = $db->query("SELECT id, full_name FROM users WHERE role IN('admin','superadmin') ORDER BY full_name")->fetchAll();
$cats   = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$success = ''; // текст успешной операции (string)
$error   = ''; // текст ошибки (string)

// --- Обработка сохранения изменений заявки ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ticket'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { // проверка CSRF-токена
        $error = 'Ошибка безопасности.';
    } else {
        // новые значения полей (с откатом к текущим, если не пришли)
        $newStatus   = $_POST['status']      ?? $ticket['status'];   // (string)
        $newPriority = $_POST['priority']    ?? $ticket['priority']; // (string)
        $newAssigned = (int)($_POST['assigned_to'] ?? 0);            // id исполнителя, 0 = не назначен (int)
        $newCat      = (int)($_POST['category_id'] ?? 0);            // id категории, 0 = нет (int)
        $newTitle    = trim($_POST['title']  ?? '');                 // новая тема (string)
        $newDesc     = trim($_POST['description'] ?? '');            // новое описание (string)

        // валидируем статус и приоритет по допустимым значениям
        if (!in_array($newStatus, ['open','in_progress','resolved','closed'])
            || !in_array($newPriority, ['low','medium','high','critical'])) {
            $error = 'Некорректные данные.';
        } else {
            // применяем изменения к заявке
            $upd = $db->prepare("
                UPDATE tickets
                SET status=?, priority=?, assigned_to=?, category_id=?, title=?, description=?
                WHERE id=?
            ");
            $upd->execute([
                $newStatus,
                $newPriority,
                $newAssigned ?: null, // 0 → NULL (никому не назначено)
                $newCat ?: null,      // 0 → NULL (без категории)
                $newTitle,
                $newDesc,
                $id
            ]);
            $success = 'Заявка обновлена.';
            // перечитываем заявку, чтобы форма показала актуальные данные
            $stmt->execute([$id]);
            $ticket = $stmt->fetch();
        }
    }
}

// --- Добавление комментария (публичного или внутреннего) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) { // проверка CSRF-токена
        $comment    = trim($_POST['comment'] ?? '');            // текст комментария (string)
        $isInternal = isset($_POST['is_internal']) ? 1 : 0;     // 1 = виден только админам (int)
        if (strlen($comment) >= 2) { // не сохраняем слишком короткие комментарии
            $db->prepare("INSERT INTO ticket_comments (ticket_id, user_id, comment, is_internal) VALUES (?,?,?,?)")
               ->execute([$id, $currentUser['id'], $comment, $isInternal]);
            // PRG-паттерн: редирект после POST к якорю #comments
            header("Location: ticket_edit.php?id=$id#comments");
            exit;
        }
    }
}

// --- Загрузка комментариев заявки ---
$comments = $db->prepare("
    SELECT tc.*, u.full_name, u.role
    FROM ticket_comments tc JOIN users u ON u.id = tc.user_id
    WHERE tc.ticket_id = ? ORDER BY tc.created_at ASC
");
$comments->execute([$id]);
$commentList = $comments->fetchAll(); // комментарии в хронологическом порядке (array)

// словари «код → подпись» для статусов и приоритетов (array<string,string>)
$statusLabels = ['open'=>'Открыта','in_progress'=>'В работе','resolved'=>'Решена','closed'=>'Закрыта'];
$prioLabels   = ['low'=>'Низкий','medium'=>'Средний','high'=>'Высокий','critical'=>'Критический'];
?>
<div class="topbar">
  <div>
    <a href="tickets.php" style="font-size:14px;color:var(--text-muted)">← К заявкам</a>
    <h1 class="page-title" style="margin-top:4px">Заявка #<?= $id ?></h1>
    <div style="display:flex;gap:10px;margin-top:8px">
      <span class="badge badge-<?= $ticket['status'] ?>"><?= $statusLabels[$ticket['status']] ?></span>
      <span class="badge badge-<?= $ticket['priority'] ?>"><?= $prioLabels[$ticket['priority']] ?></span>
    </div>
  </div>
</div>

<?php if ($success): ?><div class="alert alert-success">✅ <?= sanitize($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error">⚠️ <?= sanitize($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px">
  <div>
    <!-- Редактирование заявки -->
    <div class="card" style="margin-bottom:20px">
      <div class="card-header"><h2 class="card-title">✏️ Редактировать заявку</h2></div>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <div class="form-group">
          <label class="form-label">Тема</label>
          <input class="form-control" type="text" name="title" value="<?= sanitize($ticket['title']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Описание</label>
          <textarea class="form-control" name="description" rows="4"><?= sanitize($ticket['description']) ?></textarea>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <div class="form-group">
            <label class="form-label">Статус</label>
            <select class="form-control" name="status">
              <?php foreach ($statusLabels as $k=>$v): ?>
                <option value="<?= $k ?>" <?= $ticket['status']===$k?'selected':'' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Приоритет</label>
            <select class="form-control" name="priority">
              <?php foreach ($prioLabels as $k=>$v): ?>
                <option value="<?= $k ?>" <?= $ticket['priority']===$k?'selected':'' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Категория</label>
            <select class="form-control" name="category_id">
              <option value="">— Не выбрана —</option>
              <?php foreach ($cats as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $ticket['category_id']==$cat['id']?'selected':'' ?>>
                  <?= sanitize($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Назначить на</label>
            <select class="form-control" name="assigned_to">
              <option value="">— Не назначено —</option>
              <?php foreach ($admins as $adm): ?>
                <option value="<?= $adm['id'] ?>" <?= $ticket['assigned_to']==$adm['id']?'selected':'' ?>>
                  <?= sanitize($adm['full_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <button type="submit" name="update_ticket" class="btn btn-primary">💾 Сохранить изменения</button>
      </form>
    </div>

    <!-- Комментарии -->
    <div class="card" id="comments">
      <div class="card-header"><h2 class="card-title">💬 Комментарии (<?= count($commentList) ?>)</h2></div>
      <div class="comments-list">
        <?php foreach ($commentList as $c): ?>
          <div class="comment <?= $c['is_internal'] ? 'internal' : '' ?>">
            <div class="comment-header">
              <span>
                <span class="comment-author"><?= sanitize($c['full_name']) ?></span>
                <span class="badge badge-<?= $c['role'] ?>" style="margin-left:6px"><?= $c['role'] ?></span>
                <?php if ($c['is_internal']): ?>
                  <span class="badge" style="background:rgba(245,158,11,.15);color:var(--warning);margin-left:4px">🔒 Внутренний</span>
                <?php endif; ?>
              </span>
              <span><?= date('d.m.Y H:i', strtotime($c['created_at'])) ?></span>
            </div>
            <div><?= nl2br(sanitize($c['comment'])) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (empty($commentList)): ?>
          <div style="text-align:center;padding:20px;color:var(--text-muted)">Комментариев нет</div>
        <?php endif; ?>
      </div>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <div class="form-group">
          <label class="form-label">Добавить комментарий</label>
          <textarea class="form-control" name="comment" rows="3" placeholder="Напишите ответ пользователю..."></textarea>
        </div>
        <div style="display:flex;gap:10px;align-items:center">
          <button type="submit" name="add_comment" class="btn btn-primary btn-sm">Отправить</button>
          <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-muted);cursor:pointer">
            <input type="checkbox" name="is_internal"> Внутренний (только для админов)
          </label>
        </div>
      </form>
    </div>
  </div>

  <!-- Инфо -->
  <div>
    <div class="card">
      <div class="card-header"><h2 class="card-title">Автор заявки</h2></div>
      <div style="display:flex;flex-direction:column;gap:12px;font-size:14px">
        <div>
          <div style="color:var(--text-muted);font-size:12px;margin-bottom:3px">ИМЯ</div>
          <div><?= sanitize($ticket['author_name']) ?></div>
        </div>
        <div>
          <div style="color:var(--text-muted);font-size:12px;margin-bottom:3px">EMAIL</div>
          <div><?= sanitize($ticket['author_email']) ?></div>
        </div>
        <div>
          <div style="color:var(--text-muted);font-size:12px;margin-bottom:3px">СОЗДАНА</div>
          <div><?= date('d.m.Y H:i', strtotime($ticket['created_at'])) ?></div>
        </div>
        <div>
          <div style="color:var(--text-muted);font-size:12px;margin-bottom:3px">ОБНОВЛЕНА</div>
          <div><?= date('d.m.Y H:i', strtotime($ticket['updated_at'])) ?></div>
        </div>
      </div>
      <?php if (isSuperAdmin()): ?>
      <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border)">
        <a href="?id=<?= $id ?>&delete=1"
           onclick="return confirm('Удалить заявку #<?= $id ?>? Это необратимо!')"
           class="btn btn-danger btn-sm" style="width:100%;justify-content:center">
          🗑️ Удалить заявку
        </a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
// --- Удаление заявки (доступно только супер-администратору) ---
if (isSuperAdmin() && isset($_GET['delete'])) {
    $db->prepare("DELETE FROM tickets WHERE id=?")->execute([$id]); // безвозвратно удаляем заявку
    header('Location: tickets.php?deleted=1'); // после удаления возвращаемся к списку
    exit;
}
?>

</main></div>
</body>
</html>