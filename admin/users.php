<?php
$pageTitle = 'Пользователи';
require_once __DIR__ . '/includes/admin_layout.php';
$db = getDB();

$success = $error = '';

// Блокировка / разблокировка
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_active'])) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid !== $currentUser['id']) {
            $db->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ?")->execute([$uid]);
            $success = 'Статус обновлён.';
        }
    }
}

// Смена роли
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $uid  = (int)($_POST['user_id'] ?? 0);
        $role = $_POST['role'] ?? '';
        if ($uid !== $currentUser['id'] && in_array($role, ['user','admin'])) {
            $db->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $uid]);
            $success = 'Роль обновлена.';
        }
    }
}

$users = $db->query("
    SELECT u.*, COUNT(t.id) AS ticket_count
    FROM users u
    LEFT JOIN tickets t ON t.user_id = u.id
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();
?>
<div class="topbar">
  <div>
    <h1 class="page-title">Пользователи</h1>
    <div class="page-subtitle">Всего: <?= count($users) ?></div>
  </div>
  <a href="user_create.php" class="btn btn-primary">➕ Создать</a>
</div>

<?php if ($success): ?><div class="alert alert-success">✅ <?= sanitize($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error">⚠️ <?= sanitize($error) ?></div><?php endif; ?>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>#</th><th>Имя</th><th>Логин</th><th>Email</th>
        <th>Роль</th><th>Заявок</th><th>Статус</th><th>Дата рег.</th><th>Действия</th>
      </tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td style="color:var(--text-muted)"><?= $u['id'] ?></td>
          <td><?= sanitize($u['full_name']) ?></td>
          <td>@<?= sanitize($u['username']) ?></td>
          <td style="font-size:13px;color:var(--text-muted)"><?= sanitize($u['email']) ?></td>
          <td><span class="badge badge-<?= $u['role'] ?>"><?= $u['role'] === 'admin' ? 'Админ' : 'Юзер' ?></span></td>
          <td><a href="tickets.php?user_id=<?= $u['id'] ?>"><?= $u['ticket_count'] ?></a></td>
          <td>
            <?php if ($u['is_active']): ?>
              <span class="badge" style="background:rgba(34,197,94,.12);color:var(--success)">Активен</span>
            <?php else: ?>
              <span class="badge" style="background:rgba(239,68,68,.12);color:var(--danger)">Заблокирован</span>
            <?php endif; ?>
          </td>
          <td style="font-size:12px;color:var(--text-muted)"><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
          <td>
            <?php if ($u['id'] !== $currentUser['id']): ?>
              <div style="display:flex;gap:5px;flex-wrap:wrap">
                <form method="POST" style="display:contents">
                  <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <select name="role" class="form-control" style="padding:4px 8px;font-size:12px;width:auto" onchange="this.form.submit()">
                    <option value="user"  <?= $u['role']==='user'  ? 'selected':'' ?>>Юзер</option>
                    <option value="admin" <?= $u['role']==='admin' ? 'selected':'' ?>>Админ</option>
                  </select>
                  <button type="submit" name="change_role" class="btn btn-secondary btn-sm">💾</button>
                </form>
                <form method="POST" style="display:contents">
                  <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <button type="submit" name="toggle_active"
                    class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?>"
                    onclick="return confirm('Изменить статус?')">
                    <?= $u['is_active'] ? '🔒' : '🔓' ?>
                  </button>
                </form>
              </div>
            <?php else: ?>
              <span style="font-size:12px;color:var(--text-muted)">— вы —</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

</main></div></body></html>
