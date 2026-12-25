<?php
require __DIR__ . '/config.php';
startDbSession();

const UPLOAD_DIR = '/var/www/uploads';   // вне DocumentRoot
const MAX_SIZE   = 100 * 1024 * 1024;

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action = $_GET['action'] ?? '';
$pdo    = getPDO();

function safeExtension(string $originalName): string
{
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext === '' || !preg_match('/^[a-z0-9]{1,16}$/', $ext)) {
        return 'bin';
    }
    return $ext;
}

try {
    // === Скачивание ===
    if ($method === 'GET' && $action === 'download' && $id !== null) {
        $u = requireUser();
        $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = :id AND user_id = :u');
        $stmt->execute([':id' => $id, ':u' => $u['id']]);
        $doc = $stmt->fetch();
        if (!$doc) jsonError('Document not found', 404);

        $path = UPLOAD_DIR . '/' . $doc['stored_name'];
        if (!is_file($path)) jsonError('File missing on disk', 410);

        // Всегда attachment + nosniff: любой формат не исполнится в браузере
        header('Content-Type: ' . ($doc['mime_type'] ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . rawurlencode($doc['original_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    // === Список ===
    if ($method === 'GET') {
        $u = requireUser();
        $stmt = $pdo->prepare(
            'SELECT id, original_name, size_bytes, mime_type, uploaded_at
             FROM documents WHERE user_id = :u ORDER BY id DESC'
        );
        $stmt->execute([':u' => $u['id']]);
        jsonResponse($stmt->fetchAll());
    }

    // === Загрузка ===
    if ($method === 'POST') {
        $u = requireUser();
        checkCsrf();

        if (empty($_FILES['file'])) jsonError('Field "file" is required', 422);
        $f = $_FILES['file'];
        if ($f['error'] !== UPLOAD_ERR_OK) jsonError('Upload error #' . $f['error'], 400);
        if ($f['size'] > MAX_SIZE) jsonError('File too large (max 10 MB)', 413);

        // MIME — только для метаданных; формат не ограничиваем
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($f['tmp_name']) ?: 'application/octet-stream';

        $ext    = safeExtension($f['name']);
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest   = UPLOAD_DIR . '/' . $stored;

        // Проверяем каталог ДО move: если создать/писать нельзя — падаем до файла
        if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true) && !is_dir(UPLOAD_DIR)) {
            jsonError('Upload directory is not available', 500);
        }
        if (!is_writable(UPLOAD_DIR)) {
            jsonError('Upload directory is not writable', 500);
        }

        $pdo->beginTransaction();
        $moved = false;
        try {
            if (!move_uploaded_file($f['tmp_name'], $dest)) {
                throw new RuntimeException('Failed to store file');
            }
            $moved = true;

            $stmt = $pdo->prepare(
                'INSERT INTO documents (user_id, original_name, stored_name, size_bytes, mime_type)
                 VALUES (:u,:o,:s,:z,:m)'
            );
            $stmt->execute([
                ':u' => $u['id'],
                ':o' => $f['name'],
                ':s' => $stored,
                ':z' => $f['size'],
                ':m' => $mime,
            ]);
            $newId = (int)$pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Гарантированно убираем файл, если он уже лёг на диск
            if ($moved && is_file($dest)) {
                @unlink($dest);
            }
            jsonError('Failed to save document: ' . $e->getMessage(), 500);
        }

        jsonResponse([
            'message'      => 'Uploaded',
            'id'           => $newId,
            'download_url' => '/api/documents.php?action=download&id=' . $newId,
        ], 201);
    }

    // Удаление
    if ($method === 'DELETE' && $id !== null) {
        $u = requireUser();
        checkCsrf();
        $stmt = $pdo->prepare('SELECT * FROM documents WHERE id=:id AND user_id=:u');
        $stmt->execute([':id'=>$id,':u'=>$u['id']]);
        $doc = $stmt->fetch();
        if (!$doc) jsonError('Document not found', 404);

        $path = UPLOAD_DIR . '/' . $doc['stored_name'];
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM documents WHERE id=:id')->execute([':id'=>$id]);
            $pdo->commit();
            if (is_file($path)) @unlink($path);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            jsonError('Failed to delete document', 500);
        }
        jsonResponse(['message'=>'Deleted','id'=>$id]);
    }

    header('Allow: GET, POST, DELETE');
    jsonError('Method not allowed', 405);

} catch (Throwable $e) {
    jsonError('Server error: ' . $e->getMessage(), 500);
}