<?php
require __DIR__ . '/config.php';
require __DIR__ . '/repositories/CategoryRepository.php';

$pdo    = getPDO();
$repo   = new CategoryRepository($pdo);
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

try {
    switch ($method) {

        case 'GET':
            if ($id !== null) {
                $row = $repo->findById($id);
                if (!$row) {
                    jsonError('Category not found', 404);
                }
                jsonResponse($row);
            }
            jsonResponse($repo->all());
            break;

        case 'POST':
            requireUser();
            checkCsrf();                       // CSRF для изменяющего запроса

            $data = readJsonBody();
            if (empty($data['name'])) {
                jsonError("Field 'name' is required", 422);
            }

            $newId = $repo->create(
                (string)$data['name'],
                $data['description'] ?? null
            );
            jsonResponse($repo->findById($newId), 201);
            break;

        case 'PUT':
            requireUser();
            checkCsrf();                       // CSRF для изменяющего запроса

            if ($id === null) {
                jsonError("Parameter 'id' is required", 400);
            }
            $data = readJsonBody();
            if (empty($data['name'])) {
                jsonError("Field 'name' is required", 422);
            }

            if (!$repo->update($id, (string)$data['name'], $data['description'] ?? null)) {
                jsonError('Category not found', 404);
            }
            jsonResponse($repo->findById($id));
            break;

        case 'DELETE':
            requireUser();
            checkCsrf();                       // CSRF для изменяющего запроса

            if ($id === null) {
                jsonError("Parameter 'id' is required", 400);
            }
            if (!$repo->delete($id)) {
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