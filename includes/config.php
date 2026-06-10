<?php
define('DB_HOST',    'localhost');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_NAME',    'ticket_system');
define('DB_CHARSET', 'utf8mb4');
define('APP_NAME',   'TicketDesk');
define('SESSION_LIFETIME', 3600);

// Автоопределение базового URL.
// Работает на http://localhost/ticket-system/  →  BASE = "/ticket-system"
// Работает на http://ticket-system/            →  BASE = ""
function detectBase(): string {
    $host   = $_SERVER['HTTP_HOST']   ?? 'localhost';
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    // Если хост — просто "localhost" или IP, берём первый сегмент пути как папку проекта
    if ($host === 'localhost' || preg_match('/^\d+\.\d+\.\d+\.\d+$/', $host)) {
        $seg = explode('/', ltrim($script, '/'))[0] ?? '';
        return $seg ? '/' . $seg : '';
    }
    // Если хост — доменное имя (ticket-system, mysite.ru и т.д.) — путь не нужен
    return '';
}
define('BASE', detectBase());

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="font-family:monospace;padding:20px;background:#fee2e2;color:#991b1b;border-radius:8px;margin:20px">
                <b>Ошибка подключения к БД:</b> '.htmlspecialchars($e->getMessage()).'<br><br>
                Проверьте <code>includes/config.php</code>
            </div>');
        }
    }
    return $pdo;
}
