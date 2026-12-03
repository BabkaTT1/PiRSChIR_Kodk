<?php
// api/documents.php

require __DIR__ . '/config.php';
startDbSession();

const UPLOAD_DIR = '/var/www/html/uploads';
#const UPLOAD_DIR = '/../uploads';
const MAX_SIZE   = 10 * 1024 * 1024; // 10 MB

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action = $_GET['action'] ?? '';
$pdo    = getPDO();

try {
    // === Скачивание: GET /api/documents.php?action=download&id=N ===
    if ($method === 'GET' && $action === 'download' && $id !== null) {
        $u = requireUser();
        $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = :id AND user_id = :u');
        $stmt->execute([':id' => $id, ':u' => $u['id']]);
        $doc = $stmt->fetch();
        if (!$doc) jsonError('Document not found', 404);

        $path = UPLOAD_DIR . '/' . $doc['stored_name'];
        if (!is_file($path)) jsonError('File missing on disk', 410);

        // Отдаём PDF потоком (обходим jsonResponse)
        header('Content-Type: application/pdf');
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . rawurlencode($doc['original_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    // === Список: GET /api/documents.php ===
    if ($method === 'GET') {
        $u = requireUser();
        $stmt = $pdo->prepare(
            'SELECT id, original_name, size_bytes, mime_type, uploaded_at
             FROM documents WHERE user_id = :u ORDER BY id DESC'
        );
        $stmt->execute([':u' => $u['id']]);
        jsonResponse($stmt->fetchAll());
    }

    // === Загрузка: POST /api/documents.php (multipart, поле file) ===
    if ($method === 'POST') {
        $u = requireUser();
        checkCsrf();

        if (empty($_FILES['file'])) jsonError('Field "file" is required', 422);
        $f = $_FILES['file'];
        if ($f['error'] !== UPLOAD_ERR_OK) jsonError('Upload error #' . $f['error'], 400);
        if ($f['size'] > MAX_SIZE) jsonError('File too large (max 10 MB)', 413);

        // Проверка MIME (а не только расширения)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($f['tmp_name']);
        if ($mime !== 'application/pdf') jsonError('Only PDF allowed', 415);

        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);

        $stored = bin2hex(random_bytes(16)) . '.pdf';
        $dest   = UPLOAD_DIR . '/' . $stored;
        if (!move_uploaded_file($f['tmp_name'], $dest)) {
            jsonError('Failed to store file', 500);
        }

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

        jsonResponse([
            'message' => 'Uploaded',
            'id'      => $newId,
            'download_url' => '/api/documents.php?action=download&id=' . $newId,
        ], 201);
    }

    // === Удаление: DELETE /api/documents.php?id=N ===
    if ($method === 'DELETE' && $id !== null) {
        $u = requireUser();
        checkCsrf();
        $stmt = $pdo->prepare('SELECT * FROM documents WHERE id=:id AND user_id=:u');
        $stmt->execute([':id'=>$id,':u'=>$u['id']]);
        $doc = $stmt->fetch();
        if (!$doc) jsonError('Document not found', 404);

        @unlink(UPLOAD_DIR . '/' . $doc['stored_name']);
        $pdo->prepare('DELETE FROM documents WHERE id=:id')->execute([':id'=>$id]);
        jsonResponse(['message'=>'Deleted','id'=>$id]);
    }

    header('Allow: GET, POST, DELETE');
    jsonError('Method not allowed', 405);

} catch (Throwable $e) {
    jsonError('Server error: ' . $e->getMessage(), 500);
}
