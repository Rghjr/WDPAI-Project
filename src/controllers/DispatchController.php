<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\TicketPriority;
use App\Model\TicketStatus;
use App\Repository\AssetRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepositoryInterface;

final class DispatchController extends AppController
{
    public function __construct(
        private AssetRepository $assetRepository,
        private UserRepositoryInterface $userRepository,
        private TicketRepository $ticketRepository,
    ) {
    }

    // Trasa zwykła: /map (Centrum Dyspozytorskie i Mapa Operacyjna)
    public function map(): void
    {
        $this->requireRole('ADMIN', 'TECHNICIAN');
        $technicianId = $this->technicianIdOrFail();
        $filterTechnicianId = $this->mapTechnicianFilter();

        if ($filterTechnicianId === false) {
            return;
        }

        $this->render('map', [
            'pageTitle' => t('page_title.map'),
            'leaflet' => true,
            'mapData' => $this->buildMapData($technicianId, $filterTechnicianId),
            'technicians' => $this->assetRepository->findTechnicians(),
            'activeTechnicianFilter' => $filterTechnicianId,
            'userStats' => $this->userRepository->getStats(),
            'ticketStats' => $this->ticketRepository->getStats(null, $technicianId),
        ]);
    }

    public function mapMarkers(): void
    {
        if (!$this->requireMapApiRole()) {
            return;
        }

        $technicianId = $this->currentTechnicianId();
        $filterTechnicianId = $this->mapMarkersFilter();

        if ($filterTechnicianId === false) {
            return;
        }

        $this->renderJson($this->buildMapData($technicianId, $filterTechnicianId));
    }

    private function requireMapApiRole(): bool
    {
        if (!isset($_SESSION['user_id']) || !is_int($_SESSION['user_id'])) {
            $this->renderJson(['error' => 'Unauthorized'], 401);

            return false;
        }

        $role = $_SESSION['role'] ?? null;

        if (!is_string($role) || !in_array($role, ['ADMIN', 'TECHNICIAN'], true)) {
            $this->renderJson(['error' => 'Forbidden'], 403);

            return false;
        }

        return true;
    }

    private function mapMarkersFilter(): int|null|false
    {
        $rawFilter = $_GET['technician'] ?? null;

        if ($rawFilter === null || $rawFilter === '') {
            return null;
        }

        if (!is_string($rawFilter) || !ctype_digit($rawFilter) || (int) $rawFilter <= 0) {
            $this->renderJson(['error' => 'Bad Request'], 400);

            return false;
        }

        $filterTechnicianId = (int) $rawFilter;

        if (!$this->assetRepository->technicianExists($filterTechnicianId)) {
            $this->renderJson(['error' => 'Bad Request'], 400);

            return false;
        }

        return $filterTechnicianId;
    }

    /**
     * @return array{
     *     tickets: list<array<string, mixed>>,
     *     technicians: list<array<string, mixed>>
     * }
     */
    private function buildMapData(?int $technicianId, ?int $filterTechnicianId): array
    {
        $tickets = $this->ticketRepository->findActiveMapTickets(null, $technicianId, $filterTechnicianId);
        $technicians = $this->userRepository->findTechnicianLocations($filterTechnicianId);

        return [
            'tickets' => array_map(static function (array $row): array {
                $priority = TicketPriority::tryFrom((string) $row['priority']) ?? TicketPriority::MEDIUM;
                $status = TicketStatus::tryFrom((string) $row['status']) ?? TicketStatus::OPEN;

                return [
                    'id' => (int) $row['id'],
                    'title' => (string) $row['title'],
                    'priority' => $priority->value,
                    'priorityLabel' => t('ticket_priority.' . strtolower($priority->value)),
                    'status' => $status->value,
                    'statusLabel' => t('ticket_status.' . strtolower($status->value)),
                    'clientName' => (string) $row['client_name'],
                    'clientCity' => (string) $row['client_city'],
                    'latitude' => (float) $row['client_latitude'],
                    'longitude' => (float) $row['client_longitude'],
                    'technicianName' => trim((string) ($row['technician_name'] ?? '')) ?: t('map.unassigned'),
                    'url' => '/tickets/' . (int) $row['id'],
                ];
            }, $tickets),
            'technicians' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'name' => trim((string) $row['name']),
                'employeeCode' => (string) ($row['employee_code'] ?? ''),
                'baseLocation' => (string) ($row['base_location'] ?? ''),
                'latitude' => (float) $row['last_latitude'],
                'longitude' => (float) $row['last_longitude'],
                'lastSeenAt' => isset($row['last_seen_at']) ? (string) $row['last_seen_at'] : null,
            ], $technicians),
        ];
    }

    private function mapTechnicianFilter(): int|null|false
    {
        $rawFilter = $_GET['technician'] ?? null;

        if ($rawFilter === null || $rawFilter === '') {
            return null;
        }

        if (!is_string($rawFilter) || !ctype_digit($rawFilter) || (int) $rawFilter <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_technician_filter')]);

            return false;
        }

        $filterTechnicianId = (int) $rawFilter;

        if (!$this->assetRepository->technicianExists($filterTechnicianId)) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.technician_not_found')]);

            return false;
        }

        return $filterTechnicianId;
    }

    // Trasa zwykła: /schedule (Harmonogram i Dyspozycja Techników + Dozór UDT)
    public function schedule(): void
    {
        $this->requireRole('ADMIN', 'TECHNICIAN');
        $technicianId = $this->technicianIdOrFail();

        $activeTab = isset($_GET['tab']) && is_string($_GET['tab']) ? $_GET['tab'] : 'dispatch';
        $priorityFilter = null;
        $technicianFilter = null;
        $technicians = [];

        if ($activeTab !== 'udt') {
            $priorityFilter = $this->schedulePriorityFilter();
            if ($priorityFilter === false) {
                return;
            }

            $technicianFilter = $this->scheduleTechnicianFilter($technicianId);
            if ($technicianFilter === false) {
                return;
            }

            $technicians = $this->scheduleTechnicianOptions($technicianId);
        }

        $this->render('schedule', [
            'pageTitle' => t('page_title.schedule'),
            'activeTab' => $activeTab,
            'upcomingInspections' => $this->assetRepository->findUpcomingInspections(90),
            'scheduledTickets' => $this->ticketRepository->findAll(
                null,
                $priorityFilter?->value,
                null,
                'active',
                null,
                $technicianId,
                $technicianFilter,
            ),
            'technicians' => $technicians,
            'priorities' => TicketPriority::cases(),
            'activePriorityFilter' => $priorityFilter?->value,
            'activeTechnicianFilter' => $technicianFilter,
            'assetStats' => $this->assetRepository->getStats(),
            'ticketStats' => $this->ticketRepository->getStats(null, $technicianId),
        ]);
    }

    private function schedulePriorityFilter(): TicketPriority|null|false
    {
        $rawFilter = $_GET['priority'] ?? null;

        if ($rawFilter === null || $rawFilter === '') {
            return null;
        }

        if (!is_string($rawFilter)) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_priority_filter')]);

            return false;
        }

        $priority = TicketPriority::tryFrom(strtoupper(trim($rawFilter)));

        if ($priority === null) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_priority_filter')]);

            return false;
        }

        return $priority;
    }

    private function scheduleTechnicianFilter(?int $currentTechnicianId): int|null|false
    {
        $rawFilter = $_GET['technician'] ?? null;

        if ($rawFilter === null || $rawFilter === '') {
            return null;
        }

        if (!is_string($rawFilter) || !ctype_digit($rawFilter) || (int) $rawFilter <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => t('page_title.invalid_technician_filter')]);

            return false;
        }

        $filterTechnicianId = (int) $rawFilter;

        if ($currentTechnicianId !== null && $filterTechnicianId !== $currentTechnicianId) {
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => t('page_title.forbidden')]);

            return false;
        }

        if (!$this->assetRepository->technicianExists($filterTechnicianId)) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => t('page_title.technician_not_found')]);

            return false;
        }

        return $filterTechnicianId;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function scheduleTechnicianOptions(?int $currentTechnicianId): array
    {
        $technicians = $this->assetRepository->findTechnicians();

        if ($currentTechnicianId === null) {
            return $technicians;
        }

        return array_values(array_filter(
            $technicians,
            static fn (array $technician): bool => (int) ($technician['id'] ?? 0) === $currentTechnicianId,
        ));
    }
}
