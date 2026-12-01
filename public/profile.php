<?php
require __DIR__ . '/../api/session.php';
startAppSession();

if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$pdo = getPDO();
$message = '';

// --- Сохранение настроек (согласование контента) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_prefs'])) {
    $theme = in_array($_POST['theme'] ?? '', ['dark','light','colorblind'], true)
        ? $_POST['theme'] : 'light';
    $lang  = in_array($_POST['lang'] ?? '', ['ru','en'], true)
        ? $_POST['lang'] : 'ru';

    $_SESSION['theme'] = $theme;
    $_SESSION['lang']  = $lang;

    $stmt = $pdo->prepare('UPDATE users SET theme = :t, lang = :l WHERE id = :id');
    $stmt->execute([':t' => $theme, ':l' => $lang, ':id' => $_SESSION['user_id']]);
    $message = 'Настройки сохранены';
}

// --- Загрузка PDF ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf'])) {
    $f = $_FILES['pdf'];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $message = 'Ошибка загрузки файла';
    } elseif (($f['type'] ?? '') !== 'application/pdf') {
        $message = 'Разрешены только PDF';
    } else {
        $dir = __DIR__ . '/../storage/pdf';
        if (!is_dir($dir)) mkdir($dir, 0775, true);

        $safe = bin2hex(random_bytes(16)) . '.pdf';
        $path = $dir . '/' . $safe;

        if (move_uploaded_file($f['tmp_name'], $path)) {
            $stmt = $pdo->prepare(
                'INSERT INTO user_files (user_id, original_name, stored_path, size_bytes)
                 VALUES (:u, :n, :p, :s)'
            );
            $stmt->execute([
                ':u' => $_SESSION['user_id'],
                ':n' => $f['name'],
                ':p' => 'storage/pdf/' . $safe,
                ':s' => filesize($path),
            ]);
            $message = 'Файл загружен';
        } else {
            $message = 'Не удалось сохранить файл';
        }
    }
}

// --- Список файлов пользователя ---
$stmt = $pdo->prepare('SELECT * FROM user_files WHERE user_id = :u ORDER BY uploaded_at DESC');
$stmt->execute([':u' => $_SESSION['user_id']]);
$files = $stmt->fetchAll();

$prefs = currentPrefs();
?>
<!DOCTYPE html>
<html lang="<?= $prefs['lang'] ?>">
<head>
  <meta charset="utf-8">
  <title>Профиль — 3D Catalog</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body class="theme-<?= htmlspecialchars($prefs['theme']) ?>">
  <h1>Профиль: <?= htmlspecialchars($prefs['login']) ?></h1>
  <?php if ($message): ?><p class="info"><?= htmlspecialchars($message) ?></p><?php endif; ?>

  <section>
    <h2>Настройки отображения</h2>
    <form method="post">
      <input type="hidden" name="save_prefs" value="1">
      <label>Тема:
        <select name="theme">
          <?php foreach (['light'=>'Светлая','dark'=>'Тёмная','colorblind'=>'Для цветовой слепоты'] as $k=>$v): ?>
            <option value="<?= $k ?>" <?= $prefs['theme']===$k?'selected':'' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Язык:
        <select name="lang">
          <option value="ru" <?= $prefs['lang']==='ru'?'selected':'' ?>>Русский</option>
          <option value="en" <?= $prefs['lang']==='en'?'selected':'' ?>>English</option>
        </select>
      </label>
      <button type="submit">Сохранить</button>
    </form>
  </section>

  <section>
    <h2>Загрузка PDF</h2>
    <form method="post" enctype="multipart/form-data">
      <input type="file" name="pdf" accept="application/pdf" required>
      <button type="submit">Загрузить</button>
    </form>
  </section>

  <section>
    <h2>Мои файлы</h2>
    <ul>
      <?php foreach ($files as $f): ?>
        <li>
          <?= htmlspecialchars($f['original_name']) ?>
          (<?= number_format($f['size_bytes']/1024, 1) ?> КБ)
          — <a href="/api/download.php?id=<?= (int)$f['id'] ?>">скачать</a>
        </li>
      <?php endforeach; ?>
      <?php if (!$files): ?><li>Файлов пока нет</li><?php endif; ?>
    </ul>
  </section>

  <p><a href="/logout.php">Выйти</a> | <a href="/index.html">На главную</a></p>
</body>
</html>