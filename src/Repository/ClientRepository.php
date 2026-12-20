<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\Client;
use PDO;

final class ClientRepository
{
    private const SELECT_WITH_COUNTS = "SELECT
                c.id,
                c.name,
                c.address,
                c.city,
                c.latitude,
                c.longitude,
                c.created_at,
                COUNT(DISTINCT a.id)::int AS asset_count,
                COUNT(DISTINCT t.id) FILTER (WHERE t.status IN ('OPEN', 'IN_PROGRESS'))::int AS active_tickets_count
             FROM clients c
             LEFT JOIN assets a ON a.client_id = c.id
             LEFT JOIN tickets t ON t.asset_id = a.id";

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * @return array<int, Client>
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->query(self::SELECT_WITH_COUNTS . ' GROUP BY c.id ORDER BY c.name ASC');

        return array_map(Client::fromRow(...), $stmt->fetchAll());
    }

    public function findById(int $id): ?Client
    {
        $stmt = $this->pdo->prepare(
            self::SELECT_WITH_COUNTS . ' WHERE c.id = :id GROUP BY c.id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : Client::fromRow($row);
    }

    public function create(
        string $name,
        string $address,
        string $city,
        float $latitude,
        float $longitude,
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO clients (name, address, city, latitude, longitude)
             VALUES (:name, :address, :city, :latitude, :longitude)
             RETURNING id'
        );
        $stmt->execute([
            'name' => $name,
            'address' => $address,
            'city' => $city,
            'latitude' => $this->formatCoordinate($latitude),
            'longitude' => $this->formatCoordinate($longitude),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function update(
        int $id,
        string $name,
        string $address,
        string $city,
        float $latitude,
        float $longitude,
    ): void {
        $stmt = $this->pdo->prepare(
            'UPDATE clients SET
                name = :name,
                address = :address,
                city = :city,
                latitude = :latitude,
                longitude = :longitude
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'name' => $name,
            'address' => $address,
            'city' => $city,
            'latitude' => $this->formatCoordinate($latitude),
            'longitude' => $this->formatCoordinate($longitude),
        ]);
    }

    private function formatCoordinate(float $value): string
    {
        return number_format($value, 6, '.', '');
    }
}
