<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\Ticket;
use App\Model\TicketPriority;
use App\Model\TicketStatus;
use App\Model\VisitConflictException;
use PDO;
use PDOException;

final class TicketRepository implements TicketLookupInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * @return array<int, Ticket>
     */
    public function findAll(
        ?string $status = null,
        ?string $priority = null,
        ?string $search = null,
        ?string $filter = null,
        ?int $clientId = null,
        ?int $technicianId = null,
        ?int $assignedTechnicianId = null,
    ): array {
        $sql = 'SELECT * FROM v_ticket_overview WHERE 1=1';
        $params = [];
        $sql = $this->appendVisibilityFilter($sql, $params, $clientId, $technicianId);

        $allowedStatuses = ['OPEN', 'IN_PROGRESS', 'RESOLVED', 'CLOSED'];
        if ($status !== null && in_array($status, $allowedStatuses, true)) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }

        $allowedPriorities = ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'];
        if ($priority !== null && in_array($priority, $allowedPriorities, true)) {
            $sql .= ' AND priority = :priority';
            $params['priority'] = $priority;
        }

        if ($filter === 'urgent') {
            $sql .= " AND priority IN ('HIGH', 'CRITICAL') AND status IN ('OPEN', 'IN_PROGRESS')";
        } elseif ($filter === 'active') {
            $sql .= " AND status IN ('OPEN', 'IN_PROGRESS')";
        } elseif ($filter === 'today') {
            $sql .= " AND status IN ('OPEN', 'IN_PROGRESS') AND (scheduled_for::date <= CURRENT_DATE + INTERVAL '1 day' OR scheduled_for IS NULL)";
        }

        if ($assignedTechnicianId !== null) {
            $sql .= ' AND assigned_to = :assigned_technician_id';
            $params['assigned_technician_id'] = $assignedTechnicianId;
        }

        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (title ILIKE :search OR asset_name ILIKE :search OR asset_serial_number ILIKE :search OR client_name ILIKE :search)';
            $params['search'] = '%' . trim($search) . '%';
        }

        $sql .= " ORDER BY CASE status WHEN 'OPEN' THEN 1 WHEN 'IN_PROGRESS' THEN 2 WHEN 'RESOLVED' THEN 3 ELSE 4 END, CASE priority WHEN 'CRITICAL' THEN 1 WHEN 'HIGH' THEN 2 WHEN 'MEDIUM' THEN 3 ELSE 4 END, created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(Ticket::fromRow(...), $stmt->fetchAll());
    }

    public function findById(int $id): ?Ticket
    {
        $stmt = $this->pdo->prepare('SELECT * FROM v_ticket_overview WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : Ticket::fromRow($row);
    }

    /**
     * @return array<int, Ticket>
     */
    public function findLatestActive(int $limit = 5, ?int $clientId = null, ?int $technicianId = null): array
    {
        $sql = "SELECT * FROM v_ticket_overview
             WHERE status IN ('OPEN', 'IN_PROGRESS')";
        $params = [];
        $sql = $this->appendVisibilityFilter($sql, $params, $clientId, $technicianId);
        $sql .= " ORDER BY CASE priority WHEN 'CRITICAL' THEN 1 WHEN 'HIGH' THEN 2 WHEN 'MEDIUM' THEN 3 ELSE 4 END, created_at DESC
             LIMIT :limit";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, PDO::PARAM_INT);
        }
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(Ticket::fromRow(...), $stmt->fetchAll());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findActiveMapTickets(
        ?int $clientId = null,
        ?int $technicianId = null,
        ?int $assignedTechnicianId = null,
    ): array {
        $sql = "SELECT
                    id,
                    title,
                    priority::text AS priority,
                    status::text AS status,
                    client_name,
                    client_city,
                    client_latitude,
                    client_longitude,
                    assigned_to,
                    technician_name
                FROM v_ticket_overview
                WHERE status IN ('OPEN', 'IN_PROGRESS')
                  AND client_latitude IS NOT NULL
                  AND client_longitude IS NOT NULL";
        $params = [];
        $sql = $this->appendVisibilityFilter($sql, $params, $clientId, $technicianId);

        if ($assignedTechnicianId !== null) {
            $sql .= ' AND assigned_to = :assigned_technician_id';
            $params['assigned_technician_id'] = $assignedTechnicianId;
        }

        $sql .= " ORDER BY CASE priority WHEN 'CRITICAL' THEN 1 WHEN 'HIGH' THEN 2 WHEN 'MEDIUM' THEN 3 ELSE 4 END, created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findHistoryByTicketId(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT th.id, th.old_status, th.new_status, th.note, th.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) AS changed_by_name
             FROM ticket_history th
             LEFT JOIN users u ON u.id = th.changed_by
             WHERE th.ticket_id = :ticket_id
             ORDER BY th.created_at DESC"
        );
        $stmt->execute(['ticket_id' => $ticketId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findHistoryByAssetId(int $assetId, int $excludeTicketId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT t.id, t.title, t.description, t.priority::text AS priority, t.status::text AS status,
                    t.created_at, t.closed_at,
                    COALESCE(
                        (SELECT string_agg(th.note, ' | ' ORDER BY th.created_at ASC, th.id ASC)
                         FROM ticket_history th
                         WHERE th.ticket_id = t.id
                           AND th.note IS NOT NULL
                           AND BTRIM(th.note) <> ''),
                        ''
                    ) AS notes
             FROM tickets t
             WHERE t.asset_id = :asset_id
               AND t.id <> :exclude_ticket_id
             ORDER BY t.created_at DESC, t.id DESC"
        );
        $stmt->execute([
            'asset_id' => $assetId,
            'exclude_ticket_id' => $excludeTicketId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * @param array<int, string> $keywords
     * @return array<int, array<string, mixed>>
     */
    public function findSimilarClosedTickets(
        int $ticketId,
        int $categoryId,
        array $keywords,
        int $limit = 5,
    ): array {
        $conditions = ['a.category_id = :category_id'];
        $params = [
            'ticket_id' => $ticketId,
            'category_id' => $categoryId,
            'rank_category_id' => $categoryId,
        ];

        foreach (array_values($keywords) as $index => $keyword) {
            $trimmedKeyword = trim((string) $keyword);
            if ($trimmedKeyword === '') {
                continue;
            }

            $placeholder = 'keyword_' . $index;
            $conditions[] = "(t.title || ' ' || t.description) ILIKE :" . $placeholder;
            $params[$placeholder] = '%' . addcslashes($trimmedKeyword, '%_\\') . '%';
        }

        $sql = "SELECT t.id, t.title, t.description, t.status::text AS status, t.closed_at,
                       a.name AS asset_name, ac.name AS category_name,
                       COALESCE(
                           (SELECT string_agg(th.note, ' | ' ORDER BY th.created_at ASC, th.id ASC)
                            FROM ticket_history th
                            WHERE th.ticket_id = t.id
                              AND th.note IS NOT NULL
                              AND BTRIM(th.note) <> ''),
                           ''
                       ) AS notes
                FROM tickets t
                JOIN assets a ON a.id = t.asset_id
                JOIN asset_categories ac ON ac.id = a.category_id
                WHERE t.status = 'CLOSED'
                  AND t.id <> :ticket_id
                  AND (" . implode(' OR ', $conditions) . ")
                ORDER BY (a.category_id = :rank_category_id) DESC, t.closed_at DESC NULLS LAST, t.id DESC
                LIMIT :limit";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue(
                ':' . $name,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR,
            );
        }
        $stmt->bindValue(':limit', $limit > 0 ? $limit : 5, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findPriorityHistoryByTicketId(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT tph.id, tph.old_priority, tph.new_priority, tph.note, tph.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) AS changed_by_name
             FROM ticket_priority_history tph
             LEFT JOIN users u ON u.id = tph.changed_by
             WHERE tph.ticket_id = :ticket_id
             ORDER BY tph.created_at DESC, tph.id DESC"
        );
        $stmt->execute(['ticket_id' => $ticketId]);

        return $stmt->fetchAll();
    }

    public function findLatestNoteByTicketId(int $ticketId): ?string
    {
        $stmt = $this->pdo->prepare(
            "SELECT note
             FROM ticket_history
             WHERE ticket_id = :ticket_id
               AND note IS NOT NULL
               AND BTRIM(note) <> ''
             ORDER BY created_at DESC, id DESC
             LIMIT 1"
        );
        $stmt->execute(['ticket_id' => $ticketId]);
        $note = $stmt->fetchColumn();

        return $note === false ? null : trim((string) $note);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findPhotosByTicketId(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT tp.id, tp.file_path, tp.original_name, tp.mime_type, tp.size_bytes, tp.created_at,
                    CONCAT(u.first_name, ' ', u.last_name) AS uploaded_by_name
             FROM ticket_photos tp
             LEFT JOIN users u ON u.id = tp.uploaded_by
             WHERE tp.ticket_id = :ticket_id
             ORDER BY tp.created_at DESC"
        );
        $stmt->execute(['ticket_id' => $ticketId]);

        return $stmt->fetchAll();
    }

    public function countPhotosByTicketId(int $ticketId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM ticket_photos WHERE ticket_id = :ticket_id');
        $stmt->execute(['ticket_id' => $ticketId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPhotoByTicketId(int $ticketId, int $photoId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, ticket_id, file_path, original_name, mime_type, size_bytes
             FROM ticket_photos
             WHERE id = :photo_id AND ticket_id = :ticket_id
             LIMIT 1'
        );
        $stmt->execute([
            'photo_id' => $photoId,
            'ticket_id' => $ticketId,
        ]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<int, array{file_path: string, original_name: string, mime_type: string, size_bytes: int}> $photos
     */
    public function addPhotos(int $ticketId, ?int $uploadedBy, array $photos): void
    {
        if ($photos === []) {
            return;
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO ticket_photos (ticket_id, uploaded_by, file_path, original_name, mime_type, size_bytes)
                 VALUES (:ticket_id, :uploaded_by, :file_path, :original_name, :mime_type, :size_bytes)'
            );

            foreach ($photos as $photo) {
                $stmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
                $stmt->bindValue(
                    ':uploaded_by',
                    $uploadedBy,
                    $uploadedBy === null ? PDO::PARAM_NULL : PDO::PARAM_INT,
                );
                $stmt->bindValue(':file_path', $photo['file_path'], PDO::PARAM_STR);
                $stmt->bindValue(':original_name', $photo['original_name'], PDO::PARAM_STR);
                $stmt->bindValue(':mime_type', $photo['mime_type'], PDO::PARAM_STR);
                $stmt->bindValue(':size_bytes', $photo['size_bytes'], PDO::PARAM_INT);
                $stmt->execute();
            }

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function findLatestCriticalIncident(?int $clientId = null, ?int $technicianId = null): ?Ticket
    {
        $sql = "SELECT * FROM v_ticket_overview
             WHERE status IN ('OPEN', 'IN_PROGRESS')";
        $params = [];
        $sql = $this->appendVisibilityFilter($sql, $params, $clientId, $technicianId);
        $sql .= " ORDER BY CASE priority WHEN 'CRITICAL' THEN 1 WHEN 'HIGH' THEN 2 WHEN 'MEDIUM' THEN 3 ELSE 4 END, created_at DESC
             LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : Ticket::fromRow($row);
    }

    /**
     * @return array<int, Ticket>
     */
    public function findAiDiagnosed(int $limit = 8, ?int $clientId = null, ?int $technicianId = null): array
    {
        $sql = 'SELECT * FROM v_ticket_overview
             WHERE ai_suggestion IS NOT NULL';
        $params = [];
        $sql = $this->appendVisibilityFilter($sql, $params, $clientId, $technicianId);
        $sql .= ' ORDER BY created_at DESC
             LIMIT :limit';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, PDO::PARAM_INT);
        }
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(Ticket::fromRow(...), $stmt->fetchAll());
    }

    /**
     * @return array<string, int>
     */
    public function getStats(?int $clientId = null, ?int $technicianId = null): array
    {
        $sql = "SELECT
                COUNT(*)::int AS total,
                COUNT(*) FILTER (WHERE status = 'OPEN')::int AS open_count,
                COUNT(*) FILTER (WHERE status = 'IN_PROGRESS')::int AS in_progress_count,
                COUNT(*) FILTER (WHERE status = 'RESOLVED')::int AS resolved_count,
                COUNT(*) FILTER (WHERE status = 'CLOSED')::int AS closed_count,
                COUNT(*) FILTER (WHERE status IN ('OPEN', 'IN_PROGRESS'))::int AS active_count,
                COUNT(*) FILTER (WHERE priority IN ('CRITICAL', 'HIGH') AND status IN ('OPEN', 'IN_PROGRESS'))::int AS urgent_count,
                COUNT(*) FILTER (WHERE priority = 'CRITICAL' AND status IN ('OPEN', 'IN_PROGRESS'))::int AS critical_count
             FROM v_ticket_overview WHERE 1=1";
        $params = [];
        $sql = $this->appendVisibilityFilter($sql, $params, $clientId, $technicianId);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var array<string, int> $row */
        $row = $stmt->fetch() ?: [];

        return $row;
    }

    public function countOpen(?int $clientId = null, ?int $technicianId = null): int
    {
        $sql = "SELECT COUNT(*)::int FROM v_ticket_overview WHERE status = 'OPEN'";
        $params = [];
        $sql = $this->appendVisibilityFilter($sql, $params, $clientId, $technicianId);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function create(
        int $assetId,
        int $reportedBy,
        ?int $assignedTo,
        string $title,
        string $description,
        TicketPriority $priority = TicketPriority::MEDIUM,
    ): int {
        $stmt = $this->pdo->prepare(
            'SELECT fn_create_ticket(:asset_id, :reported_by, :assigned_to, :title, :description, :priority::ticket_priority)'
        );
        $stmt->execute([
            'asset_id' => $assetId,
            'reported_by' => $reportedBy,
            'assigned_to' => $assignedTo,
            'title' => $title,
            'description' => $description,
            'priority' => $priority->value,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function updateStatus(
        int $ticketId,
        TicketStatus $newStatus,
        ?int $changedBy = null,
        ?string $note = null,
    ): void {
        $trimmedNote = $note !== null ? trim($note) : '';
        if (
            in_array($newStatus->value, ['RESOLVED', 'CLOSED'], true)
            && $trimmedNote === ''
        ) {
            throw new \InvalidArgumentException(
                'Przejście na status "Zamknięte" lub "Rozwiązane" wymaga wprowadzenia notatki.',
            );
        }

        $this->pdo->beginTransaction();

        try {
            $lockStmt = $this->pdo->prepare(
                'SELECT status FROM tickets WHERE id = :id FOR UPDATE'
            );
            $lockStmt->execute(['id' => $ticketId]);
            $currentStatusRaw = $lockStmt->fetchColumn();
            if ($currentStatusRaw === false) {
                $this->pdo->rollBack();

                return;
            }

            $oldStatus = TicketStatus::from((string) $currentStatusRaw);

            if ($oldStatus === $newStatus) {
                if ($trimmedNote !== '') {
                    $insertStmt = $this->pdo->prepare(
                        'INSERT INTO ticket_history (ticket_id, changed_by, old_status, new_status, note)
                         VALUES (:ticket_id, :changed_by, CAST(:old_status AS ticket_status), CAST(:new_status AS ticket_status), :note)'
                    );
                    $insertStmt->execute([
                        'ticket_id' => $ticketId,
                        'changed_by' => $changedBy,
                        'old_status' => $oldStatus->value,
                        'new_status' => $newStatus->value,
                        'note' => $trimmedNote,
                    ]);
                }

                $this->pdo->commit();

                return;
            }

            if (in_array($newStatus->value, ['OPEN', 'IN_PROGRESS'], true)) {
                $this->assertNoVisitConflictForTicket($ticketId);
            }

            $stmt = $this->pdo->prepare(
                'UPDATE tickets
                 SET status = :status::ticket_status
                 WHERE id = :id'
            );
            $stmt->execute([
                'id' => $ticketId,
                'status' => $newStatus->value,
            ]);

            if ($changedBy !== null || $trimmedNote !== '') {
                $historyStmt = $this->pdo->prepare(
                    'UPDATE ticket_history
                     SET note = COALESCE(:note, note),
                         changed_by = COALESCE(:changed_by, changed_by)
                     WHERE id = (
                         SELECT id
                         FROM ticket_history
                         WHERE ticket_id = :ticket_id
                         ORDER BY created_at DESC, id DESC
                         LIMIT 1
                     )'
                );
                $historyStmt->execute([
                    'ticket_id' => $ticketId,
                    'changed_by' => $changedBy,
                    'note' => $trimmedNote !== '' ? $trimmedNote : null,
                ]);
            }

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $this->translateVisitConflict($exception);
        }
    }

    public function updatePriority(
        int $ticketId,
        TicketPriority $newPriority,
        ?int $changedBy,
        string $note,
    ): bool {
        $this->pdo->beginTransaction();

        try {
            $lockStmt = $this->pdo->prepare(
                "SELECT priority
                 FROM tickets
                 WHERE id = :id AND status IN ('OPEN', 'IN_PROGRESS')
                 FOR UPDATE"
            );
            $lockStmt->execute(['id' => $ticketId]);
            $currentPriority = $lockStmt->fetchColumn();

            if ($currentPriority === false) {
                $this->pdo->rollBack();
                return false;
            }

            $oldPriority = TicketPriority::from((string) $currentPriority);
            if ($oldPriority === $newPriority) {
                $this->pdo->rollBack();
                return false;
            }

            $updateStmt = $this->pdo->prepare(
                "UPDATE tickets
                 SET priority = CAST(:priority AS ticket_priority)
                 WHERE id = :id AND status IN ('OPEN', 'IN_PROGRESS')"
            );
            $updateStmt->execute([
                'id' => $ticketId,
                'priority' => $newPriority->value,
            ]);

            $historyStmt = $this->pdo->prepare(
                'INSERT INTO ticket_priority_history (
                    ticket_id,
                    changed_by,
                    old_priority,
                    new_priority,
                    note
                 ) VALUES (
                    :ticket_id,
                    :changed_by,
                    CAST(:old_priority AS ticket_priority),
                    CAST(:new_priority AS ticket_priority),
                    :note
                 )'
            );
            $historyStmt->execute([
                'ticket_id' => $ticketId,
                'changed_by' => $changedBy,
                'old_priority' => $oldPriority->value,
                'new_priority' => $newPriority->value,
                'note' => $note,
            ]);

            $this->pdo->commit();

            return true;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function assignTechnician(
        int $ticketId,
        ?int $technicianId,
        ?string $scheduledFor = null,
        int $visitDurationMinutes = 120,
    ): bool {
        if ($technicianId === null) {
            $stmt = $this->pdo->prepare(
                "UPDATE tickets
                 SET assigned_to = NULL,
                     scheduled_for = NULL,
                     visit_duration_minutes = 120
                 WHERE id = :id AND status IN ('OPEN', 'IN_PROGRESS')
                 RETURNING id"
            );
            $stmt->bindValue(':id', $ticketId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchColumn() !== false;
        }

        if ($scheduledFor !== null) {
            $this->assertNoVisitConflict($technicianId, $scheduledFor, $visitDurationMinutes, $ticketId);
        }

        try {
            $stmt = $this->pdo->prepare(
                "UPDATE tickets
                 SET assigned_to = :assigned_to,
                     scheduled_for = CAST(:scheduled_for AS TIMESTAMPTZ),
                     visit_duration_minutes = :visit_duration_minutes
                 WHERE id = :id AND status IN ('OPEN', 'IN_PROGRESS')
                 RETURNING id"
            );
            $stmt->bindValue(':assigned_to', $technicianId, PDO::PARAM_INT);
            $stmt->bindValue(
                ':scheduled_for',
                $scheduledFor,
                $scheduledFor === null ? PDO::PARAM_NULL : PDO::PARAM_STR,
            );
            $stmt->bindValue(':visit_duration_minutes', $visitDurationMinutes, PDO::PARAM_INT);
            $stmt->bindValue(':id', $ticketId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchColumn() !== false;
        } catch (PDOException $exception) {
            throw $this->translateVisitConflict($exception);
        }
    }

    public function updateVisit(int $ticketId, ?string $scheduledFor, int $visitDurationMinutes): bool
    {
        $technicianId = $this->findAssignedTechnicianId($ticketId);

        if ($technicianId !== null && $scheduledFor !== null) {
            $this->assertNoVisitConflict($technicianId, $scheduledFor, $visitDurationMinutes, $ticketId);
        }

        try {
            $stmt = $this->pdo->prepare(
                "UPDATE tickets
                 SET scheduled_for = CAST(:scheduled_for AS TIMESTAMPTZ),
                     visit_duration_minutes = :visit_duration_minutes
                 WHERE id = :id AND status IN ('OPEN', 'IN_PROGRESS')
                 RETURNING id"
            );
            $stmt->bindValue(
                ':scheduled_for',
                $scheduledFor,
                $scheduledFor === null ? PDO::PARAM_NULL : PDO::PARAM_STR,
            );
            $stmt->bindValue(':visit_duration_minutes', $visitDurationMinutes, PDO::PARAM_INT);
            $stmt->bindValue(':id', $ticketId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchColumn() !== false;
        } catch (PDOException $exception) {
            throw $this->translateVisitConflict($exception);
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM tickets WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    private function findAssignedTechnicianId(int $ticketId): ?int
    {
        $stmt = $this->pdo->prepare('SELECT assigned_to FROM tickets WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $ticketId]);
        $value = $stmt->fetchColumn();

        if ($value === false || $value === null) {
            return null;
        }

        return (int) $value;
    }

    private function assertNoVisitConflictForTicket(int $ticketId): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT assigned_to, scheduled_for, visit_duration_minutes
             FROM tickets
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $ticketId]);
        $row = $stmt->fetch();

        if (
            $row === false
            || $row['assigned_to'] === null
            || $row['scheduled_for'] === null
        ) {
            return;
        }

        $this->assertNoVisitConflict(
            (int) $row['assigned_to'],
            (string) $row['scheduled_for'],
            (int) $row['visit_duration_minutes'],
            $ticketId,
        );
    }

    private function assertNoVisitConflict(
        int $technicianId,
        string $scheduledFor,
        int $visitDurationMinutes,
        int $excludeTicketId,
    ): void {
        $stmt = $this->pdo->prepare(
            "WITH proposed AS (
                SELECT CAST(:scheduled_for AS TIMESTAMPTZ) AS starts_at,
                       CAST(:visit_duration_minutes AS INTEGER) AS duration_minutes
            )
            SELECT 1
            FROM tickets t, proposed p
            WHERE t.assigned_to = CAST(:technician_id AS BIGINT)
              AND t.id <> CAST(:exclude_ticket_id AS BIGINT)
              AND t.status IN ('OPEN', 'IN_PROGRESS')
              AND t.scheduled_for IS NOT NULL
              AND t.scheduled_for <= p.starts_at + p.duration_minutes * INTERVAL '1 minute'
              AND t.scheduled_for + t.visit_duration_minutes * INTERVAL '1 minute' >= p.starts_at
            LIMIT 1"
        );
        $stmt->execute([
            'technician_id' => $technicianId,
            'scheduled_for' => $scheduledFor,
            'visit_duration_minutes' => $visitDurationMinutes,
            'exclude_ticket_id' => $excludeTicketId,
        ]);

        if ($stmt->fetchColumn() !== false) {
            throw new VisitConflictException(
                'Termin wizyty koliduje z inną wizytą tego technika — wizyty nie mogą się nakładać ani stykać.',
            );
        }
    }

    private function translateVisitConflict(\Throwable $exception): \Throwable
    {
        if ($exception instanceof PDOException && (string) $exception->getCode() === '23P01') {
            return new VisitConflictException(
                'Termin wizyty koliduje z inną wizytą tego technika — wizyty nie mogą się nakładać ani stykać.',
                0,
                $exception,
            );
        }

        return $exception;
    }

    /**
     * @param array<string, int> $params
     */
    private function appendVisibilityFilter(
        string $sql,
        array &$params,
        ?int $clientId,
        ?int $technicianId,
    ): string {
        if ($clientId !== null) {
            $sql .= ' AND client_id = :client_id';
            $params['client_id'] = $clientId;
        }

        if ($technicianId !== null) {
            $sql .= " AND (assigned_to = :technician_id OR (assigned_to IS NULL AND status IN ('OPEN', 'IN_PROGRESS')))";
            $params['technician_id'] = $technicianId;
        }

        return $sql;
    }
}
