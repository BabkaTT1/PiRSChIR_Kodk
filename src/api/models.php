<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getPDO();

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("
                    SELECT m.*, c.name AS category_name
                    FROM models_3d m
                    JOIN categories c ON m.category_id = c.id
                    WHERE m.id = ?
                ");
                $stmt->execute([(int)$_GET['id']]);
                $model = $stmt->fetch();
                if ($model) {
                    http_response_code(200);
                    echo json_encode($model, JSON_UNESCAPED_UNICODE);
                } else {
                    http_response_code(404);
                    echo json_encode(['error' => 'Model not found']);
                }
            } else {
                $stmt = $pdo->query("
                    SELECT m.*, c.name AS category_name
                    FROM models_3d m
                    JOIN categories c ON m.category_id = c.id
                    ORDER BY m.id
                ");
                http_response_code(200);
                echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['title']) || empty($data['category_id']) || empty($data['format'])) {
                http_response_code(400);
                echo json_encode(['error' => 'title, category_id and format are required']);
                break;
            }
            $stmt = $pdo->prepare("
                INSERT INTO models_3d
                (category_id, title, format, polygon_count, texture_resolution, file_size_mb)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                (int)$data['category_id'],
                $data['title'],
                $data['format'],
                $data['polygon_count'] ?? 0,
                $data['texture_resolution'] ?? null,
                $data['file_size_mb'] ?? null
            ]);
            http_response_code(201);
            echo json_encode(['id' => (int)$pdo->lastInsertId(), 'message' => 'Model created'], JSON_UNESCAPED_UNICODE);
            break;

        case 'PUT':
            if (!isset($_GET['id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'ID required']);
                break;
            }
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $pdo->prepare("
                UPDATE models_3d
                SET category_id = ?, title = ?, format = ?, polygon_count = ?, texture_resolution = ?, file_size_mb = ?
                WHERE id = ?
            ");
            $stmt->execute([
                (int)$data['category_id'],
                $data['title'],
                $data['format'],
                $data['polygon_count'] ?? 0,
                $data['texture_resolution'] ?? null,
                $data['file_size_mb'] ?? null,
                (int)$_GET['id']
            ]);
            if ($stmt->rowCount() > 0) {
                http_response_code(200);
                echo json_encode(['message' => 'Model updated'], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Model not found or no changes']);
            }
            break;

        case 'DELETE':
            if (!isset($_GET['id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'ID required']);
                break;
            }
            $stmt = $pdo->prepare("DELETE FROM models_3d WHERE id = ?");
            $stmt->execute([(int)$_GET['id']]);
            if ($stmt->rowCount() > 0) {
                http_response_code(200);
                echo json_encode(['message' => 'Model deleted'], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Model not found']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}