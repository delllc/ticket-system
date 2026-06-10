<?php
require_once __DIR__ . '/config.php';

function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['lifetime'=>3600,'path'=>'/','httponly'=>true,'samesite'=>'Strict']);
        session_start();
    }
}

function isLoggedIn(): bool {
    startSession();
    return isset($_SESSION['user_id']);
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function isAdmin(): bool {
    $u = getCurrentUser();
    return $u && $u['role'] === 'admin';
}

function requireLogin(): void {
    if (!isLoggedIn()) { header('Location: '.BASE.'/login.php'); exit; }
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) { header('Location: '.BASE.'/index.php'); exit; }
}

function loginUser(string $username, string $password): array {
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE (username=? OR email=?) AND is_active=1");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password'])) {
        return ['success'=>false, 'message'=>'Неверный логин или пароль'];
    }
    startSession();
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    return ['success'=>true, 'user'=>$user];
}

function logoutUser(): void {
    startSession();
    $_SESSION = [];
    session_destroy();
}

function registerUser(array $d): array {
    $db = getDB();
    if (strlen($d['username']) < 3)
        return ['success'=>false,'message'=>'Логин минимум 3 символа'];
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL))
        return ['success'=>false,'message'=>'Некорректный email'];
    if (strlen($d['password']) < 8)
        return ['success'=>false,'message'=>'Пароль минимум 8 символов'];
    if ($d['password'] !== $d['password_confirm'])
        return ['success'=>false,'message'=>'Пароли не совпадают'];

    $chk = $db->prepare("SELECT id FROM users WHERE username=? OR email=?");
    $chk->execute([$d['username'], $d['email']]);
    if ($chk->fetch()) return ['success'=>false,'message'=>'Логин или email уже занят'];

    $hash = password_hash($d['password'], PASSWORD_BCRYPT, ['cost'=>12]);
    $db->prepare("INSERT INTO users (username,email,password,full_name) VALUES (?,?,?,?)")
       ->execute([$d['username'], $d['email'], $hash, trim($d['full_name'])]);
    return ['success'=>true];
}

function sanitize(string $s): string {
    return htmlspecialchars(trim($s), ENT_QUOTES, 'UTF-8');
}

function csrf(): string {
    startSession();
    if (empty($_SESSION['csrf_token']))
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    startSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
