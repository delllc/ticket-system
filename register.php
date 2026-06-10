<?php
// register.php
// Страница регистрации нового пользователя.
// После успешной регистрации перенаправляет на login.php с флагом ?registered=1.

require_once __DIR__ . '/includes/auth.php'; // подключаем функции авторизации и registerUser()
startSession();                              // запускаем сессию; нужна для CSRF-токена

// Если пользователь уже авторизован — форма регистрации ему не нужна
if (isLoggedIn()) {
    header('Location: index.php'); // HTTP 302 редирект на дашборд
    exit;                          // прерываем выполнение после header()
}

$error = ''; // string — сообщение об ошибке; показывается в форме при неуспешной регистрации

// Обрабатываем форму только при POST-запросе (GET = просто показываем форму)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { // ?? '' — если ключ csrf_token отсутствует, передаём пустоту
        $error = 'Ошибка безопасности.'; // токен не совпал = возможна CSRF-атака
    } else {
        // Собираем данные из POST в массив и передаём в registerUser()
        $result = registerUser([
            'username'         => trim($_POST['username']         ?? ''), // trim() — убираем пробелы по краям
            'email'            => trim($_POST['email']            ?? ''), // trim() + filter_var внутри registerUser()
            'full_name'        => trim($_POST['full_name']        ?? ''), // отображаемое имя пользователя
            'password'         => $_POST['password']              ?? '',  // НЕ trim() — пароль с пробелами технически допустим
            'password_confirm' => $_POST['password_confirm']      ?? '',  // повтор для проверки совпадения
        ]);

        if ($result['success']) { // bool — регистрация прошла успешно
            // Редиректим на страницу входа с параметром, чтобы показать приветственное сообщение
            header('Location: login.php?registered=1');
            exit;
        }

        $error = $result['message']; // string — текст ошибки от registerUser() (пароль короткий, email занят и т.д.)
    }
}

$post = $_POST; // array — сохраняем POST-данные в переменную для удобного доступа в шаблоне (восстановление полей)
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Регистрация — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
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

    <!-- Показываем ошибку только если она есть -->
    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= sanitize($error) ?></div><!-- sanitize() экранирует HTML-символы -->
    <?php endif; ?>

    <form method="POST">
      <!-- CSRF-токен обязателен в каждой форме с POST -->
      <input type="hidden" name="csrf_token" value="<?= csrf() ?>">

      <div class="form-group">
        <label class="form-label">Полное имя</label>
        <!-- value="..." — восстанавливаем введённое значение если форма вернулась с ошибкой -->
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
        <input class="form-control" type="email" name="email"<!-- type="email" — базовая проверка браузером -->
               value="<?= sanitize($post['email'] ?? '') ?>"
               placeholder="your@email.com" required>
      </div>

      <div class="form-group">
        <label class="form-label">Пароль</label>
        <!-- НЕ восстанавливаем пароль в value — нельзя показывать пароль пользователю обратно -->
        <input class="form-control" type="password" name="password"
               placeholder="Минимум 8 символов" required>
      </div>

      <div class="form-group">
        <label class="form-label">Повторите пароль</label>
        <input class="form-control" type="password" name="password_confirm"
               placeholder="Повторите пароль" required>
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
