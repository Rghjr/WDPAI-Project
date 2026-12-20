<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\AssetCategory;
use PDO;

final class AssetCategoryRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * @return array<int, AssetCategory>
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT
                ac.id,
                ac.name,
                ac.description,
                COUNT(a.id)::int AS asset_count
             FROM asset_categories ac
             LEFT JOIN assets a ON a.category_id = ac.id
             GROUP BY ac.id
             ORDER BY ac.name ASC'
        );

        return array_map(AssetCategory::fromRow(...), $stmt->fetchAll());
    }

    public function nameExists(string $name): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT EXISTS (
                SELECT 1
                FROM asset_categories
                WHERE LOWER(name) = LOWER(:name)
            )'
        );
        $stmt->execute(['name' => $name]);

        return (bool) $stmt->fetchColumn();
    }

    public function create(string $name, ?string $description): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO asset_categories (name, description)
             VALUES (:name, :description)
             RETURNING id'
        );
        $stmt->execute([
            'name' => $name,
            'description' => $description,
        ]);

        return (int) $stmt->fetchColumn();
    }
}
