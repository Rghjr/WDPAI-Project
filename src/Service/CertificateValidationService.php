<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

final class CertificateValidationService
{
    /**
     * @param array<string, mixed> $input
     * @param array<int, int> $availableTypeIds
     * @return array{
     *     errors: array<string, string>,
     *     values: array{
     *         certificate_type_id: int|null,
     *         certificate_number: string,
     *         issued_on: string|null,
     *         valid_until: string|null
     *     }
     * }
     */
    public function validate(array $input, array $availableTypeIds): array
    {
        $errors = [];
        $typeIdRaw = is_string($input['certificate_type_id'] ?? null)
            ? trim($input['certificate_type_id'])
            : '';
        $number = is_string($input['certificate_number'] ?? null)
            ? trim($input['certificate_number'])
            : '';
        $issuedOnRaw = is_string($input['issued_on'] ?? null)
            ? trim($input['issued_on'])
            : '';
        $validUntilRaw = is_string($input['valid_until'] ?? null)
            ? trim($input['valid_until'])
            : '';

        $typeId = null;
        if ($typeIdRaw === '' || !ctype_digit($typeIdRaw) || (int) $typeIdRaw <= 0) {
            $errors['certificate_type_id'] = t('validation.certificate.type_required');
        } elseif (!in_array((int) $typeIdRaw, $availableTypeIds, true)) {
            $errors['certificate_type_id'] = t('validation.certificate.type_missing');
        } else {
            $typeId = (int) $typeIdRaw;
        }

        if ($number === '') {
            $errors['certificate_number'] = t('validation.certificate.number_required');
        } elseif (mb_strlen($number) > 80) {
            $errors['certificate_number'] = t('validation.certificate.number_max');
        }

        $issuedOn = $this->validatedDate($issuedOnRaw, 'issued_on', $errors);
        $validUntil = $this->validatedDate($validUntilRaw, 'valid_until', $errors);

        if (
            $issuedOn !== null
            && $validUntil !== null
            && $validUntil < $issuedOn
        ) {
            $errors['valid_until'] = t('validation.certificate.valid_until_before_issued');
        }

        return [
            'errors' => $errors,
            'values' => [
                'certificate_type_id' => $typeId,
                'certificate_number' => $number,
                'issued_on' => $issuedOn,
                'valid_until' => $validUntil,
            ],
        ];
    }

    /**
     * @param array<string, string> $errors
     */
    private function validatedDate(string $value, string $field, array &$errors): ?string
    {
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            $errors[$field] = t('validation.certificate.date_invalid');

            return null;
        }

        return $value;
    }
}
