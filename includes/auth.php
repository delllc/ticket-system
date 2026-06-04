<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
// includes/auth.php — функции аутентификации, сессий, прав доступа и защиты от CSRF

// подключаем конфигурацию и getDB(), от которых зависят функции ниже
require_once __DIR__ . '/config.php';

/**
 * Запускает PHP-сессию с безопасными параметрами cookie (если она ещё не запущена).
 * Отвечает за: единообразную и защищённую инициализацию сессии во всём приложении.
 * @return void
 */
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) { // не запускать повторно уже активную сессию
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME, // срок жизни cookie сессии (int, секунды)
            'path'     => '/',              // cookie доступна всему сайту
            'secure'   => false,            // true в проде при работе по HTTPS
            'httponly' => true,             // запрет доступа к cookie из JS (защита от XSS-кражи)
            'samesite' => 'Strict',         // не отправлять cookie при межсайтовых переходах (защита от CSRF)
        ]);
        session_start(); // фактически стартуем сессию
    }
}

/**
 * Проверяет, авторизован ли текущий посетитель.
 * Отвечает за: быстрый ответ «вошёл ли пользователь» по наличию id в сессии.
 * @return bool true — пользователь авторизован
 */
function isLoggedIn(): bool {
    startSession();
    return isset($_SESSION['user_id']); // признак входа — сохранённый id пользователя
}

/**
 * Загружает из БД актуальную запись текущего пользователя.
 * Отвечает за: получение свежих данных профиля (роль, имя и т.д.) активного аккаунта.
 * @return array|null строка пользователя или null, если не авторизован/заблокирован
 */
function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;       // нет сессии — нет пользователя
    $db = getDB();                        // соединение с БД (PDO)
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1"); // только активные аккаунты
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;        // массив с данными пользователя либо null
}

/**
 * Проверяет, является ли текущий пользователь администратором.
 * Отвечает за: контроль доступа к админ-функциям (роли admin и superadmin).
 * @return bool true — у пользователя административная роль
 */
function isAdmin(): bool {
    $user = getCurrentUser();
    return $user && in_array($user['role'], ['admin', 'superadmin']);
}

/**
 * Проверяет, является ли текущий пользователь супер-администратором.
 * Отвечает за: разграничение действий, доступных только superadmin (пользователи, категории, удаление).
 * @return bool true — роль строго superadmin
 */
function isSuperAdmin(): bool {
    $user = getCurrentUser();
    return $user && $user['role'] === 'superadmin';
}

/**
 * Требует авторизации; неавторизованного перенаправляет на страницу входа.
 * Отвечает за: защиту страниц, доступных только вошедшим пользователям.
 * @param string $redirect URL для редиректа на страницу входа
 * @return void
 */
function requireLogin(string $redirect = '/login.php'): void {
    if (!isLoggedIn()) {
        header("Location: $redirect"); // отправляем браузеру заголовок перенаправления
        exit;                          // прекращаем выполнение, чтобы защищённый код не выполнился
    }
}

/**
 * Требует прав администратора (сначала — наличие входа).
 * Отвечает за: защиту административного раздела от обычных пользователей.
 * @return void
 */
function requireAdmin(): void {
    requireLogin(); // сначала убеждаемся, что пользователь вообще вошёл
    if (!isAdmin()) {
        header("Location: ../index.php?error=access_denied"); // нет прав — на главную с ошибкой
        exit;
    }
}

/**
 * Аутентифицирует пользователя по логину/email и паролю, создаёт сессию.
 * Отвечает за: проверку учётных данных и безопасный вход (с регенерацией id сессии).
 * @param string $username логин или email
 * @param string $password пароль в открытом виде
 * @return array ['success'=>bool, 'user'=>array]|['success'=>bool,'message'=>string]
 */
function loginUser(string $username, string $password): array {
    $db = getDB();
    // ищем активного пользователя по логину ИЛИ email
    $stmt = $db->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch(); // найденная запись пользователя (array|false)

    // пользователь не найден или пароль не совпал с хэшем
    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Неверный логин или пароль'];
    }

    startSession();
    session_regenerate_id(true);              // новый id сессии (защита от session fixation)
    $_SESSION['user_id']   = $user['id'];     // сохраняем идентификатор для последующих запросов
    $_SESSION['user_role'] = $user['role'];   // кэшируем роль в сессии
    $_SESSION['username']  = $user['username']; // кэшируем логин в сессии

    return ['success' => true, 'user' => $user];
}

/**
 * Завершает сессию текущего пользователя (выход из системы).
 * Отвечает за: полную очистку данных сессии и её уничтожение.
 * @return void
 */
function logoutUser(): void {
    startSession();
    $_SESSION = [];      // очищаем данные сессии в памяти
    session_destroy();   // уничтожаем сессию на сервере
}

/**
 * Регистрирует нового пользователя: валидирует данные, проверяет уникальность, создаёт запись.
 * Отвечает за: безопасное создание аккаунта с хэшированием пароля.
 * @param array $data поля формы: username, email, full_name, password, password_confirm
 * @return array ['success'=>bool, 'id'=>int]|['success'=>bool, 'message'=>string]
 */
function registerUser(array $data): array {
    $db = getDB();

    // --- Валидация входных данных ---
    if (strlen($data['username']) < 3) { // логин минимум 3 символа
        return ['success' => false, 'message' => 'Логин должен быть не менее 3 символов'];
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) { // корректность email
        return ['success' => false, 'message' => 'Некорректный email'];
    }
    if (strlen($data['password']) < 8) { // пароль минимум 8 символов
        return ['success' => false, 'message' => 'Пароль должен быть не менее 8 символов'];
    }
    if ($data['password'] !== $data['password_confirm']) { // совпадение паролей
        return ['success' => false, 'message' => 'Пароли не совпадают'];
    }

    // --- Проверка уникальности логина и email ---
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$data['username'], $data['email']]);
    if ($stmt->fetch()) { // запись уже существует
        return ['success' => false, 'message' => 'Такой логин или email уже зарегистрирован'];
    }

    // хэшируем пароль алгоритмом bcrypt (никогда не храним пароль в открытом виде)
    $hash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]); // (string)
    $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name) VALUES (?, ?, ?, ?)");
    $stmt->execute([$data['username'], $data['email'], $hash, trim($data['full_name'])]);

    return ['success' => true, 'id' => $db->lastInsertId()]; // id созданной записи
}

/**
 * Экранирует строку для безопасного вывода в HTML.
 * Отвечает за: защиту от XSS при отображении пользовательских данных.
 * @param string $str исходная строка
 * @return string безопасная для вывода строка
 */
function sanitize(string $str): string {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

/**
 * Возвращает CSRF-токен текущей сессии (создаёт при отсутствии).
 * Отвечает за: генерацию токена для встраивания в формы.
 * @return string CSRF-токен
 */
function csrf(): string {
    startSession();
    if (empty($_SESSION['csrf_token'])) { // токена ещё нет — генерируем
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // криптостойкий токен (string, 64 hex-символа)
    }
    return $_SESSION['csrf_token'];
}

/**
 * Проверяет присланный CSRF-токен на совпадение с токеном сессии.
 * Отвечает за: подтверждение, что запрос пришёл из формы приложения, а не от стороннего сайта.
 * @param string $token токен из отправленной формы
 * @return bool true — токен валиден
 */
function verifyCsrf(string $token): bool {
    startSession();
    // hash_equals — сравнение без утечки времени (защита от timing-атак)
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
