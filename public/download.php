<?php
require_once __DIR__ . '/session.php';
startAppSession();

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}

$id = (int)($_GET['id'] ?? 0);
$pdo = getPDO();
$stmt = $pdo->prepare('SELECT * FROM user_files WHERE id = :id AND user_id = :u');
$stmt->execute([':id' => $id, ':u' => $_SESSION['user_id']]);
$file = $stmt->fetch();

if (!$file) {
    http_response_code(404);
    exit('Not found');
}

$path = __DIR__ . '/../' . $file['stored_path'];
if (!is_file($path)) {
    http_response_code(404);
    exit('File missing');
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($file['original_name']) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);