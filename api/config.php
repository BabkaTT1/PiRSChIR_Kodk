<?php

header('Content-Type: application/json; charset=utf-8');

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $host = 'db';
        $port = 3306;
        $db   = 'appDB';
        $user = 'user';
        $pass = 'password';

        $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}

function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
        return true;
    }
    if (($_SERVER['SERVER_PORT'] ?? '') == 443) {
        return true;
    }
    return false;
}

function startDbSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    require_once __DIR__ . '/session_handler.php';

    $handler = new DbSessionHandler(getPDO(), 3600);
    session_set_save_handler($handler, true);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => isHttpsRequest(),
    ]);
    session_name('3DCATALOGSESSID');
    session_start();
}

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function jsonError(string $message, int $status = 400): void
{
    jsonResponse(['error' => $message], $status);
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        jsonError('Invalid JSON body', 400);
    }
    return $data;
}

function currentUser(): ?array
{
    startDbSession();
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = getPDO()->prepare('SELECT id, login, theme, language FROM users WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function requireUser(): array
{
    $u = currentUser();
    if (!$u) {
        jsonError('Unauthorized', 401);
    }
    return $u;
}


function csrfToken(): string
{
    startDbSession();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function checkCsrf(): void
{
    startDbSession();
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN']
         ?? $_POST['csrf_token']
         ?? '';
    error_log(sprintf(
        'CSRF debug: uri=%s session_id=%s has_session_csrf=%s sent_len=%d sent_prefix=%s',
        $_SERVER['REQUEST_URI'] ?? '',
        session_id(),
        !empty($_SESSION['csrf']) ? 'yes' : 'no',
        strlen($sent),
        substr($sent, 0, 8)
    ));
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        jsonError('CSRF token invalid', 403);
    }

    // Ротация: старый токен больше не действителен
    unset($_SESSION['csrf']);
    $new = bin2hex(random_bytes(32));
    $_SESSION['csrf'] = $new;

    // Сообщаем клиенту новый токен (клиент должен его сохранить)
    header('X-CSRF-Token: ' . $new);
    header('Access-Control-Expose-Headers: X-CSRF-Token');
}