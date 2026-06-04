<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
// подключаем функции авторизации
require_once __DIR__ . '/includes/auth.php';
startSession();
// уже вошедшего пользователя сразу перенаправляем на главную
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = ''; // текст ошибки для вывода в форме (string)
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // обработка отправки формы входа
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { // проверка CSRF-токена
        $error = 'Ошибка безопасности. Попробуйте ещё раз.';
    } else {
        // пытаемся войти по логину/email и паролю
        $result = loginUser($_POST['username'] ?? '', $_POST['password'] ?? ''); // (array)
        if ($result['success']) {
            // админов ведём в админ-панель, обычных — на пользовательскую главную
            $redirect = in_array($result['user']['role'], ['admin','superadmin']) ? 'admin/index.php' : 'index.php';
            header("Location: $redirect"); // редирект после успешного входа
            exit;
        }
        $error = $result['message']; // показываем причину неудачного входа
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Вход — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="/ticket-system/assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-box">
    <div class="auth-logo">
      <div class="logo-icon">🎫</div>
      <div class="logo-text"><?= APP_NAME ?></div>
    </div>
    <h1 class="auth-title">Добро пожаловать</h1>
    <p class="auth-sub">Войдите в свой аккаунт</p>

    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= sanitize($error) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['registered'])): ?>
      <div class="alert alert-success">✅ Регистрация успешна! Войдите в систему.</div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
      <div class="form-group">
        <label class="form-label">Логин или Email</label>
        <input class="form-control" type="text" name="username"
               value="<?= sanitize($_POST['username'] ?? '') ?>"
               placeholder="Введите логин или email" required autofocus>
      </div>
      <div class="form-group">
        <label class="form-label">Пароль</label>
        <input class="form-control" type="password" name="password" placeholder="Введите пароль" required>
      </div>
      <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center">
        Войти →
      </button>
    </form>
    <div class="auth-footer">
      Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
    </div>
    <div style="margin-top:16px;padding:12px;background:var(--bg-input);border-radius:8px;font-size:12px;color:var(--text-muted)">
      <strong>Тестовые данные:</strong><br>
      Админ: <code>admin</code> / <code>password</code><br>
      Юзер: <code>testuser</code> / <code>password</code>
    </div>
  </div>
</div>
</body>
</html>