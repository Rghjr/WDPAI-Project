<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database;
use App\Model\CertificateType;
use App\Model\UserCertificate;
use PDO;

final class CertificateRepository
{
    private const ASSIGNMENT_SELECT = "SELECT
                uc.id,
                uc.user_id,
                uc.certificate_type_id,
                ct.name AS type_name,
                ct.issuer,
                ct.description,
                uc.certificate_number,
                uc.issued_on,
                uc.valid_until,
                uc.created_at
             FROM user_certificates uc
             JOIN certificate_types ct ON ct.id = uc.certificate_type_id";

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * @return array<int, CertificateType>
     */
    public function findTypes(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, issuer, description
             FROM certificate_types
             ORDER BY name ASC'
        );
        $stmt->execute();

        return array_map(CertificateType::fromRow(...), $stmt->fetchAll());
    }

    public function findTypeById(int $id): ?CertificateType
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, issuer, description
             FROM certificate_types
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : CertificateType::fromRow($row);
    }

    /**
     * @return array<int, UserCertificate>
     */
    public function findByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            self::ASSIGNMENT_SELECT . ' WHERE uc.user_id = :user_id ORDER BY ct.name ASC, uc.id ASC'
        );
        $stmt->execute(['user_id' => $userId]);

        return array_map(UserCertificate::fromRow(...), $stmt->fetchAll());
    }

    public function findById(int $id): ?UserCertificate
    {
        $stmt = $this->pdo->prepare(self::ASSIGNMENT_SELECT . ' WHERE uc.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : UserCertificate::fromRow($row);
    }

    public function assign(
        int $userId,
        int $certificateTypeId,
        string $certificateNumber,
        ?string $issuedOn,
        ?string $validUntil,
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO user_certificates (
                user_id, certificate_type_id, certificate_number, issued_on, valid_until
             ) VALUES (
                :user_id, :certificate_type_id, :certificate_number, :issued_on, :valid_until
             )
             RETURNING id'
        );
        $stmt->execute([
            'user_id' => $userId,
            'certificate_type_id' => $certificateTypeId,
            'certificate_number' => $certificateNumber,
            'issued_on' => $issuedOn,
            'valid_until' => $validUntil,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function deleteForUser(int $userId, int $certificateId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM user_certificates
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $certificateId,
            'user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }
}
