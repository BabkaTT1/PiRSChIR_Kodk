<?php
// api/categories.php

require __DIR__ . '/config.php';

$pdo    = getPDO();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

try {
    switch ($method) {

        // GET /api/categories.php           — список
        // GET /api/categories.php?id=3      — одна запись
        case 'GET':
            if ($id !== null) {
                $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
                $stmt->execute([':id' => $id]);
                $row = $stmt->fetch();
                if (!$row) {
                    jsonError('Category not found', 404);
                }
                jsonResponse($row);
            }

            $stmt = $pdo->query('SELECT * FROM categories ORDER BY id');
            jsonResponse($stmt->fetchAll());
            break;

        // POST /api/categories.php
        case 'POST':
            $data = readJsonBody();
            if (empty($data['name'])) {
                jsonError("Field 'name' is required", 422);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO categories (name, description) VALUES (:name, :description)'
            );
            $stmt->execute([
                ':name'        => $data['name'],
                ':description' => $data['description'] ?? null,
            ]);

            $newId = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
            $stmt->execute([':id' => $newId]);
            jsonResponse($stmt->fetch(), 201);
            break;

        // PUT /api/categories.php?id=3
        case 'PUT':
            if ($id === null) {
                jsonError("Parameter 'id' is required", 400);
            }
            $data = readJsonBody();
            if (empty($data['name'])) {
                jsonError("Field 'name' is required", 422);
            }

            $stmt = $pdo->prepare(
                'UPDATE categories SET name = :name, description = :description WHERE id = :id'
            );
            $stmt->execute([
                ':id'          => $id,
                ':name'        => $data['name'],
                ':description' => $data['description'] ?? null,
            ]);

            $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            if (!$row) {
                jsonError('Category not found', 404);
            }
            jsonResponse($row);
            break;

        // DELETE /api/categories.php?id=3
        case 'DELETE':
            if ($id === null) {
                jsonError("Parameter 'id' is required", 400);
            }
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                jsonError('Category not found', 404);
            }
            jsonResponse(['message' => 'Deleted', 'id' => $id]);
            break;

        default:
            header('Allow: GET, POST, PUT, DELETE');
            jsonError('Method not allowed', 405);
    }
} catch (Throwable $e) {
    jsonError('Server error: ' . $e->getMessage(), 500);
}
