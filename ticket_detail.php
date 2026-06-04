<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
$pageTitle = 'Заявка'; // заголовок страницы (string)
// подключаем общий шаблон (проверка входа + $currentUser)
require_once __DIR__ . '/includes/layout.php';
$db = getDB(); // соединение с БД (PDO)

$id = (int)($_GET['id'] ?? 0); // id запрашиваемой заявки (int)
// тянем заявку вместе с категорией, автором и исполнителем (через self-join users)
$stmt = $db->prepare("
    SELECT t.*, c.name as cat_name,
           u.full_name as author_name, u.username as author_username,
           a.full_name as assigned_name
    FROM tickets t
    LEFT JOIN categories c ON c.id = t.category_id
    LEFT JOIN users u ON u.id = t.user_id
    LEFT JOIN users a ON a.id = t.assigned_to
    WHERE t.id = ?
");
$stmt->execute([$id]);
$ticket = $stmt->fetch(); // данные заявки (array|false)

if (!$ticket) { echo '<p>Заявка не найдена.</p></main></div></body></html>'; exit; } // заявки нет — выходим

// доступ к заявке только у её автора или у администратора
if ($ticket['user_id'] !== $currentUser['id'] && !isAdmin()) {
    header('Location: tickets.php?error=access'); // чужая заявка — редирект с ошибкой доступа
    exit;
}

// --- Добавление комментария к заявке ---
$commentError = ''; // текст ошибки добавления комментария (string)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { // проверка CSRF-токена
        $commentError = 'Ошибка безопасности.';
    } else {
        $comment = trim($_POST['comment'] ?? ''); // текст комментария (string)
        if (strlen($comment) < 2) { // слишком короткий комментарий
            $commentError = 'Комментарий слишком короткий.';
        } else {
            // сохраняем комментарий от текущего пользователя
            $stmt2 = $db->prepare("INSERT INTO ticket_comments (ticket_id, user_id, comment) VALUES (?, ?, ?)");
            $stmt2->execute([$id, $currentUser['id'], $comment]);
            // PRG-паттерн: редирект после POST к якорю #comments (защита от повторной отправки)
            header("Location: ticket_detail.php?id=$id#comments");
            exit;
        }
    }
}

// --- Загрузка списка комментариев заявки ---
$comments = $db->prepare("
    SELECT tc.*, u.full_name, u.username, u.role
    FROM ticket_comments tc
    JOIN users u ON u.id = tc.user_id
    WHERE tc.ticket_id = ?
    ORDER BY tc.created_at ASC
");
$comments->execute([$id]);
$commentList = $comments->fetchAll(); // комментарии в хронологическом порядке (array)

// словари «код → подпись» для статусов и приоритетов (array<string,string>)
$statusLabels = ['open'=>'Открыта','in_progress'=>'В работе','resolved'=>'Решена','closed'=>'Закрыта'];
$prioLabels   = ['low'=>'Низкий','medium'=>'Средний','high'=>'Высокий','critical'=>'Критический'];
?>
<div class="topbar">
  <div>
    <a href="tickets.php" style="font-size:14px;color:var(--text-muted)">← Назад к заявкам</a>
    <h1 class="page-title" style="margin-top:4px"><?= sanitize($ticket['title']) ?></h1>
    <div class="ticket-meta">
      <span class="badge badge-<?= $ticket['status'] ?>"><?= $statusLabels[$ticket['status']] ?></span>
      <span class="badge badge-<?= $ticket['priority'] ?>"><?= $prioLabels[$ticket['priority']] ?></span>
      <?php if ($ticket['cat_name']): ?>
        <span style="color:var(--text-muted);font-size:13px">🏷️ <?= sanitize($ticket['cat_name']) ?></span>
      <?php endif; ?>
      <span style="color:var(--text-muted);font-size:13px">📅 <?= date('d.m.Y H:i', strtotime($ticket['created_at'])) ?></span>
      <?php if ($ticket['assigned_name']): ?>
        <span style="color:var(--text-muted);font-size:13px">👤 Назначено: <?= sanitize($ticket['assigned_name']) ?></span>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if (isset($_GET['created'])): ?>
  <div class="alert alert-success">✅ Заявка успешно создана! Мы рассмотрим её в ближайшее время.</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px">
  <div>
    <div class="card" style="margin-bottom:20px">
      <div class="card-header">
        <h2 class="card-title">Описание</h2>
      </div>
      <div style="white-space:pre-wrap;line-height:1.7"><?= sanitize($ticket['description']) ?></div>
    </div>

    <!-- Комментарии -->
    <div class="card" id="comments">
      <div class="card-header">
        <h2 class="card-title">💬 Комментарии (<?= count($commentList) ?>)</h2>
      </div>
      <?php if ($commentError): ?>
        <div class="alert alert-error">⚠️ <?= sanitize($commentError) ?></div>
      <?php endif; ?>
      <div class="comments-list">
        <?php foreach ($commentList as $c): ?>
          <div class="comment">
            <div class="comment-header">
              <span>
                <span class="comment-author"><?= sanitize($c['full_name']) ?></span>
                <span class="badge badge-<?= $c['role'] ?>" style="margin-left:6px"><?= $c['role'] ?></span>
              </span>
              <span><?= date('d.m.Y H:i', strtotime($c['created_at'])) ?></span>
            </div>
            <div><?= nl2br(sanitize($c['comment'])) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (empty($commentList)): ?>
          <div style="text-align:center;padding:20px;color:var(--text-muted)">Комментариев пока нет</div>
        <?php endif; ?>
      </div>
      <?php if (!in_array($ticket['status'], ['closed'])): ?>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
        <div class="form-group">
          <label class="form-label">Добавить комментарий</label>
          <textarea class="form-control" name="comment" rows="3" placeholder="Напишите комментарий..."></textarea>
        </div>
        <button type="submit" name="add_comment" class="btn btn-primary btn-sm">Отправить</button>
      </form>
      <?php else: ?>
        <div class="alert alert-info">ℹ️ Заявка закрыта. Комментарии недоступны.</div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Информация -->
  <div>
    <div class="card">
      <div class="card-header"><h2 class="card-title">Информация</h2></div>
      <div style="display:flex;flex-direction:column;gap:14px;font-size:14px">
        <div>
          <div style="color:var(--text-muted);font-size:12px;margin-bottom:4px">АВТОР</div>
          <div><?= sanitize($ticket['author_name']) ?></div>
        </div>
        <div>
          <div style="color:var(--text-muted);font-size:12px;margin-bottom:4px">СОЗДАНА</div>
          <div><?= date('d.m.Y H:i', strtotime($ticket['created_at'])) ?></div>
        </div>
        <div>
          <div style="color:var(--text-muted);font-size:12px;margin-bottom:4px">ОБНОВЛЕНА</div>
          <div><?= date('d.m.Y H:i', strtotime($ticket['updated_at'])) ?></div>
        </div>
        <div>
          <div style="color:var(--text-muted);font-size:12px;margin-bottom:4px">СТАТУС</div>
          <span class="badge badge-<?= $ticket['status'] ?>"><?= $statusLabels[$ticket['status']] ?></span>
        </div>
        <div>
          <div style="color:var(--text-muted);font-size:12px;margin-bottom:4px">ПРИОРИТЕТ</div>
          <span class="badge badge-<?= $ticket['priority'] ?>"><?= $prioLabels[$ticket['priority']] ?></span>
        </div>
      </div>
      <?php if (isAdmin()): ?>
        <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border)">
          <a href="admin/ticket_edit.php?id=<?= $ticket['id'] ?>" class="btn btn-secondary btn-sm" style="width:100%;justify-content:center">
            ⚙️ Управление (Админ)
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

</main></div>
</body>
</html>