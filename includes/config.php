<?php
/**
 * Учебная версия файла.
 * Добавлены поясняющие комментарии и заготовки для типизации.
 * Проверяйте совместимость перед использованием в продакшене.
 */
// includes/config.php — глобальная конфигурация приложения и точка подключения к БД

// --- Параметры подключения к MySQL ---
define('DB_HOST', 'localhost');     // хост сервера БД (string)
define('DB_USER', 'root');          // имя пользователя БД (string)
define('DB_PASS', '');              // пароль пользователя БД (string)
define('DB_NAME', 'ticket_system'); // имя базы данных (string)
define('DB_CHARSET', 'utf8mb4');    // кодировка соединения, поддерживает эмодзи (string)

// --- Параметры самого приложения ---
define('APP_NAME', 'TicketDesk');                     // отображаемое название приложения (string)
define('APP_URL', 'http://localhost/ticket-system');  // базовый URL приложения (string)
define('SESSION_LIFETIME', 3600); // время жизни сессии в секундах = 1 час (int)

/**
 * Возвращает единственное (singleton) подключение к БД через PDO.
 * Отвечает за: ленивое создание соединения и его переиспользование между вызовами.
 * @return PDO готовый объект соединения с базой данных
 */
function getDB(): PDO {
    static $pdo = null; // кэш соединения между вызовами в рамках одного запроса (PDO|null)
    if ($pdo === null) { // создаём соединение только при первом обращении
        try {
            // строка подключения DSN для драйвера mysql (string)
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            // настройки поведения PDO (array)
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // бросать исключения при ошибках SQL
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // возвращать строки как ассоц. массивы
                PDO::ATTR_EMULATE_PREPARES   => false,                   // реальные подготовленные запросы (защита от SQL-инъекций)
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options); // открываем соединение (PDO)
        } catch (PDOException $e) {
            // при сбое подключения показываем понятное сообщение и прерываем выполнение
            die('<div style="font-family:monospace;padding:20px;background:#fee2e2;color:#991b1b;border-radius:8px;margin:20px">
                <strong>Ошибка подключения к БД:</strong> ' . htmlspecialchars($e->getMessage()) . '
                <br><br>Проверьте настройки в <code>includes/config.php</code>
            </div>');
        }
    }
    return $pdo; // возвращаем готовое (или уже существующее) соединение
}