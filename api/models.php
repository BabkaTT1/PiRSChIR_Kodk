<?php
require __DIR__ . '/config.php';
require __DIR__ . '/repositories/ModelRepository.php';

$pdo    = getPDO();
$repo   = new ModelRepository($pdo);
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

$allowedFields = ['category_id', 'title', 'format', 'polygon_count',
                  'texture_resolution', 'file_size_mb'];

function filterInput(array $data, array $allowed): array
{
    return array_intersect_key($data, array_flip($allowed));
}

/**
 * Единая валидация для create и update (претензия №9).
 * При $partial = true проверяются только присутствующие поля,
 * но если поле присутствует — оно проверяется на непустоту.
 */
function validateModelInput(array $data, bool $partial = false): array
{
    $errors = [];

    if (!$partial || array_key_exists('category_id', $data)) {
        if (empty($data['category_id']) || !is_numeric($data['category_id'])) {
            $errors['category_id'] = "Field 'category_id' is required and must be numeric";
        }
    }

    if (!$partial || array_key_exists('title', $data)) {
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            $errors['title'] = "Field 'title' cannot be empty";
        } elseif (mb_strlen($title) > 200) {
            $errors['title'] = "Field 'title' is too long (max 200)";
        }
    }

    if (!$partial || array_key_exists('format', $data)) {
        $format = trim((string)($data['format'] ?? ''));
        if ($format === '') {
            $errors['format'] = "Field 'format' cannot be empty";
        } elseif (mb_strlen($format) > 20) {
            $errors['format'] = "Field 'format' is too long (max 20)";
        }
    }

    if (array_key_exists('polygon_count', $data) && $data['polygon_count'] !== null) {
        if (!is_numeric($data['polygon_count']) || (int)$data['polygon_count'] < 0) {
            $errors['polygon_count'] = "Field 'polygon_count' must be >= 0";
        }
    }

    if (array_key_exists('file_size_mb', $data) && $data['file_size_mb'] !== null) {
        if (!is_numeric($data['file_size_mb']) || (float)$data['file_size_mb'] < 0) {
            $errors['file_size_mb'] = "Field 'file_size_mb' must be >= 0";
        }
    }

    return $errors;
}

try {
    switch ($method) {

        case 'GET':
            if ($id !== null) {
                $row = $repo->findById($id);
                if (!$row) {
                    jsonError('Model not found', 404);
                }
                jsonResponse($row);
            }

            if (isset($_GET['category_id'])) {
                jsonResponse($repo->byCategory((int)$_GET['category_id']));
            }

            jsonResponse($repo->all());
            break;

        case 'POST':
            requireUser();
            checkCsrf();

            $data = filterInput(readJsonBody(), $allowedFields);
            $errors = validateModelInput($data, partial: false);
            if ($errors) {
                jsonResponse(['errors' => $errors], 422);
            }

            if (!$repo->categoryExists((int)$data['category_id'])) {
                jsonError('Category not found', 422);
            }

            $newId = $repo->create($data);
            jsonResponse($repo->findById($newId), 201);
            break;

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

            // Та же валидация, что и при создании, но только для присутствующих полей
            $errors = validateModelInput($data, partial: true);
            if ($errors) {
                jsonResponse(['errors' => $errors], 422);
            }

            if (array_key_exists('category_id', $data)
                && !$repo->categoryExists((int)$data['category_id'])) {
                jsonError('Category not found', 422);
            }

            $repo->update($id, $data);
            $row = $repo->findById($id);
            if (!$row) {
                jsonError('Model not found', 404);
            }
            jsonResponse($row);
            break;

        case 'DELETE':
            requireUser();
            checkCsrf();

            if ($id === null) {
                jsonError("Parameter 'id' is required", 400);
            }
            if (!$repo->delete($id)) {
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