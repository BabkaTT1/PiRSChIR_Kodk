<?php
require __DIR__ . '/../api/session.php';
startAppSession();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $stmt = getPDO()->prepare('SELECT * FROM users WHERE login = :l');
    $stmt->execute([':l' => $login]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password_hash'])) {
        session_regenerate_id(true); // защита от fixation
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['login']   = $user['login'];
        $_SESSION['theme']   = $user['theme'];
        $_SESSION['lang']    = $user['lang'];
        header('Location: /profile.php');
        exit;
    }
    $error = 'Неверный логин или пароль';
}
$prefs = currentPrefs();
?>
<!DOCTYPE html>
<html lang="<?= $prefs['lang'] ?>">
<head>
  <meta charset="utf-8">
  <title>Вход — 3D Catalog</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body class="theme-<?= htmlspecialchars($prefs['theme']) ?>">
  <h1>Вход</h1>
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form method="post">
    <label>Логин <input name="login" required></label>
    <label>Пароль <input type="password" name="password" required></label>
    <button type="submit">Войти</button>
  </form>
  <p><a href="/index.html">На главную</a></p>
</body>
</html>