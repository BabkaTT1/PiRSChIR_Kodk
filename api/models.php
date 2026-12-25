<?php
require __DIR__ . '/config.php';

$pdo    = getPDO();
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

// Допустимые поля для записи
$allowedFields = ['category_id', 'title', 'format', 'polygon_count',
                  'texture_resolution', 'file_size_mb'];

function filterInput(array $data, array $allowed): array
{
    return array_intersect_key($data, array_flip($allowed));
}

try {
    switch ($method) {

        case 'GET':
            if ($id !== null) {
                $stmt = $pdo->prepare('SELECT * FROM models_3d WHERE id = :id');
                $stmt->execute([':id' => $id]);
                $row = $stmt->fetch();
                if (!$row) {
                    jsonError('Model not found', 404);
                }
                jsonResponse($row);
            }

            if (isset($_GET['category_id'])) {
                $stmt = $pdo->prepare(
                    'SELECT * FROM models_3d WHERE category_id = :cid ORDER BY id'
                );
                $stmt->execute([':cid' => (int) $_GET['category_id']]);
                jsonResponse($stmt->fetchAll());
            }

            $stmt = $pdo->query('SELECT * FROM models_3d ORDER BY id');
            jsonResponse($stmt->fetchAll());
            break;

        // POST /api/models.php
        case 'POST':
            requireUser();
            checkCsrf();
            $data = filterInput(readJsonBody(), $allowedFields);

            if (empty($data['category_id']) || empty($data['title']) || empty($data['format'])) {
                jsonError("Fields 'category_id', 'title', 'format' are required", 422);
            }

            // Проверка существования категории
            $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE id = :id');
            $stmt->execute([':id' => $data['category_id']]);
            if (!$stmt->fetchColumn()) {
                jsonError('Category not found', 422);
            }

            $fields = array_keys($data);
            $placeholders = array_map(fn($f) => ':' . $f, $fields);

            $sql = 'INSERT INTO models_3d (' . implode(', ', $fields) . ') VALUES ('
                 . implode(', ', $placeholders) . ')';

            $params = [];
            foreach ($data as $k => $v) {
                $params[':' . $k] = $v;
            }
            $pdo->prepare($sql)->execute($params);

            $newId = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('SELECT * FROM models_3d WHERE id = :id');
            $stmt->execute([':id' => $newId]);
            jsonResponse($stmt->fetch(), 201);
            break;

        // PUT /api/models.php?id=3
        case 'PUT':
            requireUser();
            checkCsrf();
            if ($id === null) {
                jsonError("Parameter 'id' is required", 400);
            }
            $data = filterInput(readJsonBody(), $allowedFields);
            if (empty($data)) {
                jsonError('No fields to update', 422);
            }

            $set = [];
            $params = [':id' => $id];
            foreach ($data as $k => $v) {
                $set[] = "$k = :$k";
                $params[":$k"] = $v;
            }

            $sql = 'UPDATE models_3d SET ' . implode(', ', $set) . ' WHERE id = :id';
            $pdo->prepare($sql)->execute($params);

            $stmt = $pdo->prepare('SELECT * FROM models_3d WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            if (!$row) {
                jsonError('Model not found', 404);
            }
            jsonResponse($row);
            break;

        // DELETE /api/models.php?id=3
        case 'DELETE':
            requireUser();
            checkCsrf();
            if ($id === null) {
                jsonError("Parameter 'id' is required", 400);
            }
            $stmt = $pdo->prepare('DELETE FROM models_3d WHERE id = :id');
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                jsonError('Model not found', 404);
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