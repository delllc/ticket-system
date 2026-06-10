<?php
$pageTitle = 'Создать пользователя';
require_once __DIR__ . '/includes/admin_layout.php';
$db = getDB();

$success = $error = '';
$post    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Ошибка безопасности.';
    } else {
        $post     = $_POST;
        $username = trim($_POST['username']  ?? '');
        $email    = trim($_POST['email']     ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $password = $_POST['password']       ?? '';
        $passConf = $_POST['password_confirm'] ?? '';
        $role     = in_array($_POST['role'] ?? '', ['user','admin']) ? $_POST['role'] : 'user';

        if (strlen($username) < 3) {
            $error = 'Логин минимум 3 символа.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Некорректный email.';
        } elseif (strlen($password) < 8) {
            $error = 'Пароль минимум 8 символов.';
        } elseif ($password !== $passConf) {
            $error = 'Пароли не совпадают.';
        } else {
            $chk = $db->prepare("SELECT id FROM users WHERE username=? OR email=?");
            $chk->execute([$username, $email]);
            if ($chk->fetch()) {
                $error = 'Логин или email уже занят.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]);
                $db->prepare("INSERT INTO users (username,email,password,full_name,role) VALUES (?,?,?,?,?)")
                   ->execute([$username, $email, $hash, $fullName, $role]);
                $success = "Пользователь «{$username}» создан.";
                $post = [];
            }
        }
    }
}
?>
<div class="topbar">
  <div>
    <h1 class="page-title">Создать пользователя</h1>
    <div class="page-subtitle">Ручная регистрация</div>
  </div>
  <a href="users.php" class="btn btn-secondary">← Назад</a>
</div>

<?php if ($success): ?><div class="alert alert-success">✅ <?= sanitize($success) ?> <a href="users.php">← К списку</a></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error">⚠️ <?= sanitize($error) ?></div><?php endif; ?>

<div class="card" style="max-width:520px">
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
    <div class="form-group">
      <label class="form-label">Полное имя</label>
      <input class="form-control" type="text" name="full_name" value="<?= sanitize($post['full_name'] ?? '') ?>" required>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
      <div class="form-group">
        <label class="form-label">Логин</label>
        <input class="form-control" type="text" name="username" value="<?= sanitize($post['username'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Роль</label>
        <select class="form-control" name="role">
          <option value="user"  <?= ($post['role'] ?? 'user') === 'user'  ? 'selected':'' ?>>Пользователь</option>
          <option value="admin" <?= ($post['role'] ?? '')     === 'admin' ? 'selected':'' ?>>Администратор</option>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Email</label>
      <input class="form-control" type="email" name="email" value="<?= sanitize($post['email'] ?? '') ?>" required>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
      <div class="form-group">
        <label class="form-label">Пароль</label>
        <input class="form-control" type="password" name="password" placeholder="Минимум 8 символов" required>
      </div>
      <div class="form-group">
        <label class="form-label">Повторите пароль</label>
        <input class="form-control" type="password" name="password_confirm" required>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Создать пользователя</button>
  </form>
</div>

</main></div></body></html>
