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
            $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            $row ? jsonOut($row) : jsonOut(['error' => 'Not found'], 404);
        }
        $rows = $pdo->query('SELECT * FROM categories ORDER BY id')->fetchAll();
        jsonOut($rows);
        break;

    case 'POST':
        $b = readBody();
        if (empty($b['name'])) jsonOut(['error' => 'name is required'], 400);
        $stmt = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
        $stmt->execute([$b['name'], $b['description'] ?? null]);
        $newId = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$newId]);
        jsonOut($stmt->fetch(), 201);
        break;

    case 'PUT':
        if (!$id) jsonOut(['error' => 'id is required'], 400);
        $b = readBody();
        if (empty($b['name'])) jsonOut(['error' => 'name is required'], 400);
        $stmt = $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
        $stmt->execute([$b['name'], $b['description'] ?? null, $id]);
        if ($stmt->rowCount() === 0) jsonOut(['error' => 'Not found'], 404);
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        jsonOut($stmt->fetch());
        break;

    case 'DELETE':
        if (!$id) jsonOut(['error' => 'id is required'], 400);
        $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) jsonOut(['error' => 'Not found'], 404);
        jsonOut(['message' => "Category $id deleted"], 200);
        break;

    default:
        jsonOut(['error' => 'Method not allowed'], 405);
}