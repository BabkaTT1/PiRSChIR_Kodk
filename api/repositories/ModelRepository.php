<?php
final class ModelRepository
{
    public function __construct(private PDO $pdo) {}

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM models_3d ORDER BY id')->fetchAll();
    }

    public function byCategory(int $categoryId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM models_3d WHERE category_id = :cid ORDER BY id'
        );
        $stmt->execute([':cid' => $categoryId]);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM models_3d WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function categoryExists(int $categoryId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM categories WHERE id = :id');
        $stmt->execute([':id' => $categoryId]);
        return (bool)$stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $fields = array_keys($data);
        $placeholders = array_map(fn($f) => ':' . $f, $fields);

        $sql = 'INSERT INTO models_3d (' . implode(', ', $fields) . ') VALUES ('
             . implode(', ', $placeholders) . ')';

        $params = [];
        foreach ($data as $k => $v) {
            $params[':' . $k] = $v;
        }
        $this->pdo->prepare($sql)->execute($params);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $set = [];
        $params = [':id' => $id];
        foreach ($data as $k => $v) {
            $set[] = "$k = :$k";
            $params[":$k"] = $v;
        }

        $sql = 'UPDATE models_3d SET ' . implode(', ', $set) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM models_3d WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}