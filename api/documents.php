<?php
require __DIR__ . '/config.php';
startDbSession();

const UPLOAD_DIR = '/var/www/uploads';
const MAX_SIZE   = 10 * 1024 * 1024; // 10 MB

// Белый список расширений на модельки, текстурочки и файлы с возможными пояснениями
const ALLOWED_EXT = [
    'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'rtf',
    'zip', 'rar', '7z', 'tar', 'gz',
    'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'bmp',
    'obj', 'fbx', 'stl', 'gltf', 'glb', 'blend',
];

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action = $_GET['action'] ?? '';
$pdo    = getPDO();

function safeExtension(string $originalName): string {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext === '' || !preg_match('/^[a-z0-9]{1,10}$/', $ext)) {
        return 'bin';
    }
    return in_array($ext, ALLOWED_EXT, true) ? $ext : 'bin';
}

function mimeForDownload(string $mime): string {
    return $mime !== '' ? $mime : 'application/octet-stream';
}

try {
    if ($method === 'GET' && $action === 'download' && $id !== null) {
        $u = requireUser();
        $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = :id AND user_id = :u');
        $stmt->execute([':id' => $id, ':u' => $u['id']]);
        $doc = $stmt->fetch();
        if (!$doc) jsonError('Document not found', 404);

        $path = UPLOAD_DIR . '/' . $doc['stored_name'];
        if (!is_file($path)) jsonError('File missing on disk', 410);

        // Отдаём файл потоком
        header('Content-Type: ' . mimeForDownload($doc['mime_type']));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . rawurlencode($doc['original_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    if ($method === 'GET') {
        $u = requireUser();
        $stmt = $pdo->prepare(
            'SELECT id, original_name, size_bytes, mime_type, uploaded_at
             FROM documents WHERE user_id = :u ORDER BY id DESC'
        );
        $stmt->execute([':u' => $u['id']]);
        jsonResponse($stmt->fetchAll());
    }

    if ($method === 'POST') {
        $u = requireUser();
        checkCsrf();

        if (empty($_FILES['file'])) jsonError('Field "file" is required', 422);
        $f = $_FILES['file'];
        if ($f['error'] !== UPLOAD_ERR_OK) jsonError('Upload error #' . $f['error'], 400);
        if ($f['size'] > MAX_SIZE) jsonError('File too large (max 10 MB)', 413);

        // MIME определяем через finfo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($f['tmp_name']) ?: 'application/octet-stream';

        $ext    = safeExtension($f['name']);
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest   = UPLOAD_DIR . '/' . $stored;

        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0775, true);
        }

        // Транзакция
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
            $pdo->rollBack();
            if ($moved && is_file($dest)) {
                @unlink($dest); // убираем файл, чтобы не остался без записи в БД
            }
            jsonError('Failed to save document: ' . $e->getMessage(), 500);
        }

        jsonResponse([
            'message'      => 'Uploaded',
            'id'           => $newId,
            'download_url' => '/api/documents.php?action=download&id=' . $newId,
        ], 201);
    }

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
            // Файл удаляем после успешного коммита; если не удалось — не критично
            if (is_file($path)) @unlink($path);
        } catch (Throwable $e) {
            $pdo->rollBack();
            jsonError('Failed to delete document', 500);
        }
        jsonResponse(['message'=>'Deleted','id'=>$id]);
    }

    header('Allow: GET, POST, DELETE');
    jsonError('Method not allowed', 405);

} catch (Throwable $e) {
    jsonError('Server error: ' . $e->getMessage(), 500);
}