<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\Asset;
use App\Model\AssetApprovalStatus;
use App\Model\AssetStatus;
use PDO;

final class AssetRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * @return array<int, Asset>
     */
    public function findAll(
        ?string $category = null,
        ?string $status = null,
        ?string $search = null,
        ?AssetApprovalStatus $approvalStatus = null,
        ?int $clientId = null,
    ): array {
        $sql = "SELECT
                    a.*,
                    ac.name AS category_name,
                    c.name AS client_name,
                    c.city AS client_city,
                    c.address AS client_address,
                    CONCAT(u.first_name, ' ', u.last_name) AS technician_name,
                    u.employee_code AS technician_code,
                    (
                        SELECT t.id
                        FROM tickets t
                        WHERE t.asset_id = a.id AND t.status IN ('OPEN', 'IN_PROGRESS')
                        ORDER BY t.created_at DESC
                        LIMIT 1
                    ) AS active_ticket_id
                FROM assets a
                JOIN asset_categories ac ON ac.id = a.category_id
                JOIN clients c ON c.id = a.client_id
                LEFT JOIN users u ON u.id = a.assigned_technician_id
                WHERE 1=1";
        $params = [];

        if ($category !== null && trim($category) !== '') {
            $sql .= ' AND ac.name = :category';
            $params['category'] = trim($category);
        }

        $allowedStatuses = ['OPERATIONAL', 'IN_REPAIR', 'OUT_OF_SERVICE'];
        if ($status !== null && in_array($status, $allowedStatuses, true)) {
            $sql .= ' AND a.status = :status';
            $params['status'] = $status;
        }

        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (a.name ILIKE :search OR a.serial_number ILIKE :search OR ac.name ILIKE :search OR c.name ILIKE :search OR c.city ILIKE :search)';
            $params['search'] = '%' . trim($search) . '%';
        }

        if ($approvalStatus !== null) {
            $sql .= ' AND a.approval_status = :approval_status';
            $params['approval_status'] = $approvalStatus->value;
        }

        if ($clientId !== null) {
            $sql .= ' AND a.client_id = :client_id';
            $params['client_id'] = $clientId;
        }

        $sql .= ' ORDER BY a.id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(Asset::fromRow(...), $stmt->fetchAll());
    }

    public function findById(int $id): ?Asset
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                a.*,
                ac.name AS category_name,
                c.name AS client_name,
                c.city AS client_city,
                c.address AS client_address,
                c.latitude AS client_latitude,
                c.longitude AS client_longitude,
                CONCAT(u.first_name, ' ', u.last_name) AS technician_name,
                u.employee_code AS technician_code,
                (
                    SELECT t.id
                    FROM tickets t
                    WHERE t.asset_id = a.id AND t.status IN ('OPEN', 'IN_PROGRESS')
                    ORDER BY t.created_at DESC
                    LIMIT 1
                ) AS active_ticket_id
            FROM assets a
            JOIN asset_categories ac ON ac.id = a.category_id
            JOIN clients c ON c.id = a.client_id
            LEFT JOIN users u ON u.id = a.assigned_technician_id
            WHERE a.id = :id
            LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : Asset::fromRow($row);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findCategories(): array
    {
        $stmt = $this->pdo->query('SELECT id, name FROM asset_categories ORDER BY name ASC');

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findCategoryOverview(int $categoryId, int $excludeAssetId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT name, manufacturer, model, status::text AS status, operating_hours
             FROM assets
             WHERE category_id = :category_id
               AND id <> :exclude_asset_id
             ORDER BY name ASC, id ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':exclude_asset_id', $excludeAssetId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit > 0 ? $limit : 10, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findTechnicians(): array
    {
        $stmt = $this->pdo->query(
            "SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) AS name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE r.name = 'TECHNICIAN' AND u.account_status = 'ACTIVE'
             ORDER BY u.first_name ASC, u.last_name ASC"
        );

        return $stmt->fetchAll();
    }

    public function categoryExists(int $id): bool
    {
        return $this->recordExists('asset_categories', $id);
    }

    public function clientExists(int $id): bool
    {
        return $this->recordExists('clients', $id);
    }

    public function technicianExists(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT EXISTS (
                SELECT 1
                FROM users u
                JOIN roles r ON r.id = u.role_id
                WHERE u.id = :id AND r.name = 'TECHNICIAN' AND u.account_status = 'ACTIVE'
            )"
        );
        $stmt->execute(['id' => $id]);

        return (bool) $stmt->fetchColumn();
    }

    public function serialNumberExists(string $serialNumber, ?int $excludeAssetId = null): bool
    {
        if ($excludeAssetId !== null) {
            $stmt = $this->pdo->prepare('SELECT EXISTS (SELECT 1 FROM assets WHERE serial_number = :serial_number AND id <> :id)');
            $stmt->execute([
                'serial_number' => $serialNumber,
                'id' => $excludeAssetId,
            ]);

            return (bool) $stmt->fetchColumn();
        }

        $stmt = $this->pdo->prepare('SELECT EXISTS (SELECT 1 FROM assets WHERE serial_number = :serial_number)');
        $stmt->execute(['serial_number' => $serialNumber]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findUpcomingInspections(int $days = 60): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM v_upcoming_inspections
             WHERE days_until_inspection <= :days
             ORDER BY next_inspection_at ASC'
        );
        $stmt->bindValue('days', $days, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findClientLocations(?int $technicianId = null): array
    {
        $sql = "SELECT
                c.id,
                c.name,
                c.address,
                c.city,
                c.latitude,
                c.longitude,
                COUNT(DISTINCT a.id)::int AS asset_count,
                COUNT(DISTINCT t.id) FILTER (WHERE t.status IN ('OPEN', 'IN_PROGRESS'))::int AS active_tickets_count
             FROM clients c
             LEFT JOIN assets a ON a.client_id = c.id
             LEFT JOIN tickets t ON t.asset_id = a.id";
        $params = [];

        if ($technicianId !== null) {
            $sql .= " AND (t.assigned_to = :technician_id OR (t.assigned_to IS NULL AND t.status IN ('OPEN', 'IN_PROGRESS')))";
            $params['technician_id'] = $technicianId;
        }

        $sql .= ' GROUP BY c.id ORDER BY active_tickets_count DESC, c.name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, int>
     */
    public function getStats(?int $clientId = null): array
    {
        $sql = "SELECT
                COUNT(*)::int AS total,
                COUNT(*) FILTER (WHERE status = 'OPERATIONAL')::int AS operational_count,
                COUNT(*) FILTER (WHERE status = 'IN_REPAIR')::int AS in_repair_count,
                COUNT(*) FILTER (WHERE status = 'OUT_OF_SERVICE')::int AS out_of_service_count,
                COUNT(*) FILTER (WHERE next_inspection_at IS NOT NULL AND next_inspection_at <= CURRENT_DATE + INTERVAL '30 days')::int AS due_30_days,
                COUNT(*) FILTER (WHERE next_inspection_at IS NOT NULL AND next_inspection_at <= CURRENT_DATE + INTERVAL '7 days')::int AS due_7_days
             FROM assets";
        $params = [];

        if ($clientId !== null) {
            $sql .= ' WHERE client_id = :client_id';
            $params['client_id'] = $clientId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var array<string, int> $row */
        $row = $stmt->fetch() ?: [];

        return $row;
    }

    public function create(
        int $clientId,
        int $categoryId,
        string $name,
        string $serialNumber,
        AssetStatus $status = AssetStatus::OPERATIONAL,
        ?string $manufacturer = null,
        ?string $model = null,
        ?int $productionYear = null,
        ?string $udtNumber = null,
        ?string $locationDetails = null,
        ?int $assignedTechnicianId = null,
        ?string $nextInspectionAt = null,
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO assets (
                client_id, category_id, name, serial_number, status, approval_status,
                manufacturer, model, production_year, udt_number, location_details,
                assigned_technician_id, next_inspection_at
            ) VALUES (
                :client_id, :category_id, :name, :serial_number, :status::asset_status, :approval_status::asset_approval_status,
                :manufacturer, :model, :production_year, :udt_number, :location_details,
                :assigned_technician_id, :next_inspection_at
            )
            RETURNING id'
        );
        $stmt->execute([
            'client_id' => $clientId,
            'category_id' => $categoryId,
            'name' => $name,
            'serial_number' => $serialNumber,
            'status' => $status->value,
            'approval_status' => AssetApprovalStatus::PENDING->value,
            'manufacturer' => $manufacturer,
            'model' => $model,
            'production_year' => $productionYear,
            'udt_number' => $udtNumber,
            'location_details' => $locationDetails,
            'assigned_technician_id' => $assignedTechnicianId,
            'next_inspection_at' => $nextInspectionAt,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function updateAndReview(
        int $id,
        int $clientId,
        int $categoryId,
        string $name,
        string $serialNumber,
        AssetStatus $status,
        ?string $manufacturer,
        ?string $model,
        ?int $productionYear,
        ?string $udtNumber,
        ?string $locationDetails,
        ?int $assignedTechnicianId,
        ?string $nextInspectionAt,
        AssetApprovalStatus $approvalStatus,
    ): void {
        $stmt = $this->pdo->prepare(
            'UPDATE assets SET
                client_id = :client_id,
                category_id = :category_id,
                name = :name,
                serial_number = :serial_number,
                status = :status::asset_status,
                manufacturer = :manufacturer,
                model = :model,
                production_year = :production_year,
                udt_number = :udt_number,
                location_details = :location_details,
                assigned_technician_id = :assigned_technician_id,
                next_inspection_at = :next_inspection_at,
                approval_status = :approval_status::asset_approval_status
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'client_id' => $clientId,
            'category_id' => $categoryId,
            'name' => $name,
            'serial_number' => $serialNumber,
            'status' => $status->value,
            'manufacturer' => $manufacturer,
            'model' => $model,
            'production_year' => $productionYear,
            'udt_number' => $udtNumber,
            'location_details' => $locationDetails,
            'assigned_technician_id' => $assignedTechnicianId,
            'next_inspection_at' => $nextInspectionAt,
            'approval_status' => $approvalStatus->value,
        ]);
    }

    public function updateApprovalStatus(int $id, AssetApprovalStatus $approvalStatus): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE assets SET approval_status = :approval_status::asset_approval_status WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'approval_status' => $approvalStatus->value,
        ]);
    }

    private function recordExists(string $table, int $id): bool
    {
        $allowedTables = ['asset_categories', 'clients'];
        if (!in_array($table, $allowedTables, true)) {
            throw new \InvalidArgumentException('Unsupported table name.');
        }

        $stmt = $this->pdo->prepare("SELECT EXISTS (SELECT 1 FROM {$table} WHERE id = :id)");
        $stmt->execute(['id' => $id]);

        return (bool) $stmt->fetchColumn();
    }
}
