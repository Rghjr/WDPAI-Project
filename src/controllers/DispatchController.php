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

        $tickets = $this->ticketRepository->findActiveMapTickets(null, $technicianId, $filterTechnicianId);
        $technicians = $this->userRepository->findTechnicianLocations($filterTechnicianId);

        $mapData = [
            'tickets' => array_map(static function (array $row): array {
                $priority = TicketPriority::tryFrom((string) $row['priority']) ?? TicketPriority::MEDIUM;
                $status = TicketStatus::tryFrom((string) $row['status']) ?? TicketStatus::OPEN;

                return [
                    'id' => (int) $row['id'],
                    'title' => (string) $row['title'],
                    'priority' => $priority->value,
                    'priorityLabel' => $priority->label(),
                    'status' => $status->value,
                    'statusLabel' => $status->label(),
                    'clientName' => (string) $row['client_name'],
                    'clientCity' => (string) $row['client_city'],
                    'latitude' => (float) $row['client_latitude'],
                    'longitude' => (float) $row['client_longitude'],
                    'technicianName' => trim((string) ($row['technician_name'] ?? '')) ?: 'Nieprzypisane',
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

        $this->render('map', [
            'pageTitle' => 'Centrum Dyspozytorskie – Mapa Operacyjna GIS',
            'leaflet' => true,
            'mapData' => $mapData,
            'technicians' => $this->assetRepository->findTechnicians(),
            'activeTechnicianFilter' => $filterTechnicianId,
            'userStats' => $this->userRepository->getStats(),
            'ticketStats' => $this->ticketRepository->getStats(null, $technicianId),
        ]);
    }

    private function mapTechnicianFilter(): int|null|false
    {
        $rawFilter = $_GET['technician'] ?? null;

        if ($rawFilter === null || $rawFilter === '') {
            return null;
        }

        if (!is_string($rawFilter) || !ctype_digit($rawFilter) || (int) $rawFilter <= 0) {
            http_response_code(400);
            $this->render('not-found', ['pageTitle' => 'Nieprawidłowy filtr technika']);

            return false;
        }

        $filterTechnicianId = (int) $rawFilter;

        if (!$this->assetRepository->technicianExists($filterTechnicianId)) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Nie znaleziono technika']);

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

        $this->render('schedule', [
            'pageTitle' => 'Harmonogram i Dyspozycja Zespołu UR',
            'activeTab' => $activeTab,
            'upcomingInspections' => $this->assetRepository->findUpcomingInspections(90),
            'scheduledTickets' => $this->ticketRepository->findAll(null, null, null, 'today', null, $technicianId),
            'assetStats' => $this->assetRepository->getStats(),
            'ticketStats' => $this->ticketRepository->getStats(null, $technicianId),
        ]);
    }
}
