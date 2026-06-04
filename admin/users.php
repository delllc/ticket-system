<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
$pageTitle = 'Пользователи'; // заголовок страницы (string)
// подключаем шаблон админ-панели (проверка прав админа + $currentUser)
require_once __DIR__ . '/includes/admin_layout.php';
// раздел доступен только супер-администратору
if (!isSuperAdmin()) { header('Location: index.php?error=access'); exit; }
$db = getDB(); // соединение с БД (PDO)

$success = $error = ''; // сообщения об успехе/ошибке (string)

// --- Смена роли пользователя ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { // проверка CSRF-токена
        $error = 'Ошибка безопасности.';
    } else {
        $uid  = (int)$_POST['user_id'];  // id изменяемого пользователя (int)
        $role = $_POST['role'] ?? '';    // новая роль (string)
        if ($uid === $currentUser['id']) { // защита: нельзя понизить самого себя
            $error = 'Нельзя изменить собственную роль.';
        } elseif (!in_array($role, ['user','admin','superadmin'])) { // валидная роль
            $error = 'Некорректная роль.';
        } else {
            $db->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role, $uid]); // применяем роль
            $success = 'Роль обновлена.';
        }
    }
}

// --- Блокировка / разблокировка пользователя ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_active'])) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) { // проверка CSRF-токена
        $uid = (int)$_POST['user_id']; // id пользователя (int)
        if ($uid !== $currentUser['id']) { // нельзя заблокировать самого себя
            // переключаем флаг активности: 1→0, 0→1
            $db->prepare("UPDATE users SET is_active = 1 - is_active WHERE id=?")->execute([$uid]);
            $success = 'Статус пользователя обновлён.';
        }
    }
}

// список пользователей с подсчётом числа их заявок (подзапрос) (array)
$users = $db->query("
    SELECT u.*,
           (SELECT COUNT(*) FROM tickets WHERE user_id = u.id) as ticket_count
    FROM users u ORDER BY u.created_at DESC
")->fetchAll();

// карта «код роли → подпись» (array<string,string>)
$roleLabels = ['user'=>'Пользователь','admin'=>'Администратор','superadmin'=>'Супер-адмін'];
?>
<div class="topbar">
  <div>
    <h1 class="page-title">Пользователи</h1>
    <div class="page-subtitle">Управление аккаунтами (<?= count($users) ?>)</div>
  </div>
</div>

<?php if ($success): ?><div class="alert alert-success">✅ <?= sanitize($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error">⚠️ <?= sanitize($error) ?></div><?php endif; ?>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th>#</th><th>Имя</th><th>Email</th><th>Логин</th>
        <th>Роль</th><th>Заявок</th><th>Статус</th><th>Дата рег.</th><th>Действия</th>
      </tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td style="color:var(--text-muted)"><?= $u['id'] ?></td>
          <td><?= sanitize($u['full_name']) ?></td>
          <td style="font-size:13px;color:var(--text-muted)"><?= sanitize($u['email']) ?></td>
          <td><?= sanitize($u['username']) ?></td>
          <td><span class="badge badge-<?= $u['role'] ?>"><?= $roleLabels[$u['role']] ?></span></td>
          <td>
            <a href="tickets.php?user_id=<?= $u['id'] ?>" style="font-size:13px">
              <?= $u['ticket_count'] ?>
            </a>
          </td>
          <td>
            <?php if ($u['is_active']): ?>
              <span class="badge" style="background:rgba(34,197,94,.12);color:var(--success)">✅ Активен</span>
            <?php else: ?>
              <span class="badge" style="background:rgba(239,68,68,.12);color:var(--danger)">🔒 Заблокирован</span>
            <?php endif; ?>
          </td>
          <td style="font-size:13px;color:var(--text-muted)"><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
          <td>
            <?php if ($u['id'] !== $currentUser['id']): ?>
              <div style="display:flex;gap:6px;flex-wrap:wrap">
                <!-- Смена роли -->
                <form method="POST" style="display:inline">
                  <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <select name="role" class="form-control" style="padding:4px 8px;font-size:12px;height:auto;display:inline;width:auto" onchange="this.form.submit()">
                    <?php foreach ($roleLabels as $k=>$v): ?>
                      <option value="<?= $k ?>" <?= $u['role']===$k?'selected':'' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" name="change_role" class="btn btn-secondary btn-sm">💾</button>
                </form>
                <!-- Блокировка -->
                <form method="POST" style="display:inline">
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

</main></div>
</body>
</html>