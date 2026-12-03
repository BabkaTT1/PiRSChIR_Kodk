<?php
// api/auth.php

require __DIR__ . '/config.php';
startDbSession();

$action = $_GET['action'] ?? 'me';
$pdo    = getPDO();

try {
    switch ($action) {

        // POST /api/auth.php?action=register  {login,password,theme,language}
        case 'register':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('POST required', 405);
            $data = readJsonBody();
            if (empty($data['login']) || empty($data['password'])) {
                jsonError("Fields 'login' and 'password' are required", 422);
            }
            $theme = in_array($data['theme'] ?? 'light', ['light','dark','colorblind'], true)
                     ? ($data['theme'] ?? 'light') : 'light';
            $lang  = in_array($data['language'] ?? 'ru', ['ru','en'], true)
                     ? ($data['language'] ?? 'ru') : 'ru';

            $hash = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (login, password_hash, theme, language) VALUES (:l,:h,:t,:g)'
            );
            try {
                $stmt->execute([':l'=>$data['login'],':h'=>$hash,':t'=>$theme,':g'=>$lang]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') jsonError('Login already exists', 409);
                throw $e;
            }
            jsonResponse(['message' => 'Registered', 'id' => (int)$pdo->lastInsertId()], 201);

        // POST /api/auth.php?action=login  {login,password}
        case 'login':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('POST required', 405);
            $data = readJsonBody();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE login = :l');
            $stmt->execute([':l' => $data['login'] ?? '']);
            $u = $stmt->fetch();
            if (!$u || !password_verify($data['password'] ?? '', $u['password_hash'])) {
                jsonError('Invalid login or password', 401);
            }
            session_regenerate_id(true);          // защита от session fixation
            $_SESSION['user_id'] = (int)$u['id'];
            $_SESSION['csrf']    = bin2hex(random_bytes(32));
            jsonResponse([
                'message' => 'Logged in',
                'user'    => ['id'=>(int)$u['id'],'login'=>$u['login'],
                              'theme'=>$u['theme'],'language'=>$u['language']],
                'csrf'    => $_SESSION['csrf'],
            ]);

        // POST /api/auth.php?action=logout
        case 'logout':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('POST required', 405);
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            session_destroy();
            jsonResponse(['message' => 'Logged out']);

        // GET /api/auth.php?action=me
        case 'me':
            $u = currentUser();
            if (!$u) jsonResponse(['authenticated' => false]);
            jsonResponse([
                'authenticated' => true,
                'user'          => $u,
                'csrf'          => csrfToken(),
            ]);

        // PUT /api/auth.php?action=update_prefs  {theme,language}
        case 'update_prefs':
            if ($_SERVER['REQUEST_METHOD'] !== 'PUT') jsonError('PUT required', 405);
            checkCsrf();
            $u = requireUser();
            $data = readJsonBody();
            $theme = in_array($data['theme'] ?? $u['theme'], ['light','dark','colorblind'], true)
                     ? ($data['theme'] ?? $u['theme']) : $u['theme'];
            $lang  = in_array($data['language'] ?? $u['language'], ['ru','en'], true)
                     ? ($data['language'] ?? $u['language']) : $u['language'];

            $stmt = $pdo->prepare('UPDATE users SET theme=:t, language=:g WHERE id=:id');
            $stmt->execute([':t'=>$theme,':g'=>$lang,':id'=>$u['id']]);
            jsonResponse(['message'=>'Updated','theme'=>$theme,'language'=>$lang]);

        default:
            jsonError('Unknown action', 404);
    }
} catch (Throwable $e) {
    jsonError('Server error: ' . $e->getMessage(), 500);
}
