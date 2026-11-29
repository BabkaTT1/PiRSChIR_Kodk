<?php
require_once __DIR__ . '/../db.php';

try {
    $pdo = getPDO();
} catch (Throwable $e) {
    jsonOut(['error' => 'DB connection failed'], 500);
}

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare(
                'SELECT m.*, c.name AS category_name
                 FROM models_3d m
                 JOIN categories c ON c.id = m.category_id
                 WHERE m.id = ?'
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            $row ? jsonOut($row) : jsonOut(['error' => 'Not found'], 404);
        }
        $catId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;
        if ($catId) {
            $stmt = $pdo->prepare(
                'SELECT m.*, c.name AS category_name
                 FROM models_3d m
                 JOIN categories c ON c.id = m.category_id
                 WHERE m.category_id = ? ORDER BY m.id'
            );
            $stmt->execute([$catId]);
            jsonOut($stmt->fetchAll());
        }
        $rows = $pdo->query(
            'SELECT m.*, c.name AS category_name
             FROM models_3d m
             JOIN categories c ON c.id = m.category_id
             ORDER BY m.id'
        )->fetchAll();
        jsonOut($rows);
        break;

    case 'POST':
        $b = readBody();
        foreach (['category_id', 'title', 'format'] as $f) {
            if (empty($b[$f])) jsonOut(['error' => "$f is required"], 400);
        }
        $stmt = $pdo->prepare(
            'INSERT INTO models_3d
             (category_id, title, format, polygon_count, texture_resolution, file_size_mb)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int)$b['category_id'],
            $b['title'],
            $b['format'],
            $b['polygon_count'] ?? 0,
            $b['texture_resolution'] ?? null,
            $b['file_size_mb'] ?? null,
        ]);
        $newId = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare(
            'SELECT m.*, c.name AS category_name
             FROM models_3d m JOIN categories c ON c.id = m.category_id
             WHERE m.id = ?'
        );
        $stmt->execute([$newId]);
        jsonOut($stmt->fetch(), 201);
        break;

    case 'PUT':
        if (!$id) jsonOut(['error' => 'id is required'], 400);
        $b = readBody();
        foreach (['category_id', 'title', 'format'] as $f) {
            if (empty($b[$f])) jsonOut(['error' => "$f is required"], 400);
        }
        $stmt = $pdo->prepare(
            'UPDATE models_3d
             SET category_id = ?, title = ?, format = ?,
                 polygon_count = ?, texture_resolution = ?, file_size_mb = ?
             WHERE id = ?'
        );
        $stmt->execute([
            (int)$b['category_id'],
            $b['title'],
            $b['format'],
            $b['polygon_count'] ?? 0,
            $b['texture_resolution'] ?? null,
            $b['file_size_mb'] ?? null,
            $id,
        ]);
        $stmt = $pdo->prepare(
            'SELECT m.*, c.name AS category_name
             FROM models_3d m JOIN categories c ON c.id = m.category_id
             WHERE m.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $row ? jsonOut($row) : jsonOut(['error' => 'Not found'], 404);
        break;

    case 'DELETE':
        if (!$id) jsonOut(['error' => 'id is required'], 400);
        $stmt = $pdo->prepare('DELETE FROM models_3d WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) jsonOut(['error' => 'Not found'], 404);
        jsonOut(['message' => "Model $id deleted"], 200);
        break;

    default:
        jsonOut(['error' => 'Method not allowed'], 405);
}