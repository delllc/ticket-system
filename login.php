<?php
// login.php
// Страница авторизации. Доступна только неавторизованным пользователям.
// При успешном входе перенаправляет в нужную панель в зависимости от роли.

require_once __DIR__ . '/includes/auth.php'; // подключаем модуль авторизации; __DIR__ = папка текущего файла
startSession();                              // запускаем сессию до любых проверок

// Если пользователь уже авторизован — незачем показывать форму входа, отправляем на главную
if (isLoggedIn()) {
    header('Location: index.php'); // HTTP 302 редирект на дашборд
    exit;                          // останавливаем выполнение после header()
}

$error = ''; // string — сообщение об ошибке для вывода в форме; пусто = ошибок нет

// Обрабатываем отправку формы только при POST-запросе
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Проверяем CSRF-токен — убеждаемся что форма отправлена с нашего сайта
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { // ?? '' — если ключа нет, передаём пустую строку
        $error = 'Ошибка безопасности. Попробуйте ещё раз.';
    } else {
        // Пытаемся войти с введёнными данными
        $result = loginUser(
            $_POST['username'] ?? '', // string — логин или email из формы; ?? '' — защита от undefined index
            $_POST['password'] ?? ''  // string — пароль из формы
        );

        if ($result['success']) { // bool — вход успешен
            // Определяем куда редиректить в зависимости от роли пользователя
            $redirect = $result['user']['role'] === 'admin'
                ? 'admin/index.php'  // string — администраторы идут в панель администратора
                : 'index.php';       // string — обычные пользователи идут на пользовательский дашборд

            header("Location: $redirect");
            exit;
        }

        $error = $result['message']; // string — текст ошибки из loginUser() ('Неверный логин или пароль')
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Вход — <?= APP_NAME ?></title><!-- APP_NAME — константа из config.php -->
  <link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page"><!-- центрирующий контейнер по всему экрану -->
  <div class="auth-box"><!-- белая/тёмная карточка с формой -->

    <!-- Логотип приложения -->
    <div class="auth-logo">
      <div class="logo-icon">🎫</div>
      <div class="logo-text"><?= APP_NAME ?></div><!-- выводим название из константы -->
    </div>

    <h1 class="auth-title">Добро пожаловать</h1>
    <p class="auth-sub">Войдите в свой аккаунт</p>

    <!-- Блок ошибки: показывается только если $error не пустой -->
    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= sanitize($error) ?></div><!-- sanitize() экранирует HTML -->
    <?php endif; ?>

    <!-- Уведомление об успешной регистрации (приходим сюда с register.php?registered=1) -->
    <?php if (isset($_GET['registered'])): ?>
      <div class="alert alert-success">✅ Регистрация успешна! Войдите в систему.</div>
    <?php endif; ?>

    <!-- Форма входа: method="POST" — данные идут в теле запроса, не в URL -->
    <form method="POST" autocomplete="off"><!-- autocomplete="off" — не предлагаем браузерные подсказки -->

      <!-- Скрытое поле с CSRF-токеном: вставляется в каждую форму -->
      <input type="hidden" name="csrf_token" value="<?= csrf() ?>"><!-- csrf() генерирует/возвращает токен -->

      <div class="form-group">
        <label class="form-label">Логин или Email</label>
        <input class="form-control" type="text" name="username"
               value="<?= sanitize($_POST['username'] ?? '') ?>"<!-- восстанавливаем введённое значение при ошибке -->
               placeholder="Введите логин или email" required autofocus><!-- autofocus — курсор сразу в это поле -->
      </div>

      <div class="form-group">
        <label class="form-label">Пароль</label>
        <input class="form-control" type="password" name="password"
               placeholder="Введите пароль" required><!-- type="password" — браузер скрывает символы -->
      </div>

      <!-- Кнопка отправки формы -->
      <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center">
        Войти →
      </button>
    </form>

    <!-- Ссылка на регистрацию -->
    <div class="auth-footer">
      Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
    </div>

    <!-- Подсказка для разработчика/тестировщика (в продакшне следует убрать) -->
    <div style="margin-top:16px;padding:12px;background:var(--bg-input);border-radius:8px;font-size:12px;color:var(--text-muted)">
      <strong>Тестовые данные:</strong><br>
      Админ: <code>admin</code> / <code>password</code><br>
      Юзер: <code>testuser</code> / <code>password</code>
    </div>

  </div>
</div>
</body>
</html>
