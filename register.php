<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
// подключаем функции авторизации
require_once __DIR__ . '/includes/auth.php';
startSession();
// уже вошедшего пользователя регистрировать незачем — на главную
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = ''; // текст ошибки для вывода в форме (string)
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // обработка отправки формы регистрации
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { // проверка CSRF-токена
        $error = 'Ошибка безопасности.';
    } else {
        // собираем и очищаем поля формы, передаём в регистрацию
        $result = registerUser([
            'username'         => trim($_POST['username'] ?? ''),
            'email'            => trim($_POST['email'] ?? ''),
            'full_name'        => trim($_POST['full_name'] ?? ''),
            'password'         => $_POST['password'] ?? '',
            'password_confirm' => $_POST['password_confirm'] ?? '',
        ]); // (array)
        if ($result['success']) {
            // успех — отправляем на страницу входа с пометкой об успешной регистрации
            header('Location: login.php?registered=1');
            exit;
        }
        $error = $result['message']; // показываем причину отказа (например, занятый логин)
    }
}
$post = $_POST; // сохранённые значения формы для повторного заполнения полей (array)
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Регистрация — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="/ticket-system/assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-box">
    <div class="auth-logo">
      <div class="logo-icon">🎫</div>
      <div class="logo-text"><?= APP_NAME ?></div>
    </div>
    <h1 class="auth-title">Создать аккаунт</h1>
    <p class="auth-sub">Заполните форму для регистрации</p>

    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= sanitize($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
      <div class="form-group">
        <label class="form-label">Полное имя</label>
        <input class="form-control" type="text" name="full_name"
               value="<?= sanitize($post['full_name'] ?? '') ?>"
               placeholder="Иван Иванов" required>
      </div>
      <div class="form-group">
        <label class="form-label">Логин</label>
        <input class="form-control" type="text" name="username"
               value="<?= sanitize($post['username'] ?? '') ?>"
               placeholder="Минимум 3 символа" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email</label>
        <input class="form-control" type="email" name="email"
               value="<?= sanitize($post['email'] ?? '') ?>"
               placeholder="your@email.com" required>
      </div>
      <div class="form-group">
        <label class="form-label">Пароль</label>
        <input class="form-control" type="password" name="password" placeholder="Минимум 8 символов" required>
      </div>
      <div class="form-group">
        <label class="form-label">Повторите пароль</label>
        <input class="form-control" type="password" name="password_confirm" placeholder="Повторите пароль" required>
      </div>
      <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center">
        Зарегистрироваться →
      </button>
    </form>
    <div class="auth-footer">
      Уже есть аккаунт? <a href="login.php">Войти</a>
    </div>
  </div>
</div>
</body>
</html>