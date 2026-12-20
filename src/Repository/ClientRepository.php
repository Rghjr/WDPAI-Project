<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\Client;
use PDO;

final class ClientRepository
{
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
        $stmt = $this->pdo->query(
            "SELECT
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
             LEFT JOIN tickets t ON t.asset_id = a.id
             GROUP BY c.id
             ORDER BY c.name ASC"
        );

        return array_map(Client::fromRow(...), $stmt->fetchAll());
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
            'latitude' => number_format($latitude, 6, '.', ''),
            'longitude' => number_format($longitude, 6, '.', ''),
        ]);

        return (int) $stmt->fetchColumn();
    }
}
