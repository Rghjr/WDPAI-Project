<?php

declare(strict_types=1);

namespace App\Service;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class MailService implements InspectionReminderNotifierInterface
{
    private string $host;
    private int $port;
    private string $from;

    public function __construct(?string $host = null, ?int $port = null, ?string $from = null)
    {
        $this->host = $host ?? self::env('SMTP_HOST', 'mailpit');
        $configuredPort = $port ?? (int) self::env('SMTP_PORT', '1025');
        $this->port = $configuredPort > 0 ? $configuredPort : 1025;
        $this->from = $from ?? self::env('SMTP_FROM', 'no-reply@example.com');
    }

    public function sendWelcomeEmail(string $recipientEmail, string $firstName): void
    {
        $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');

        $this->sendHtmlMessage(
            $recipientEmail,
            'Dziękujemy za rejestrację w AssetFix AI, ' . $firstName . '!',
            '<p>Cześć ' . $safeFirstName . '!</p>'
                . '<p>Dziękujemy za rejestrację w AssetFix AI. Twoje konto zostało utworzone i oczekuje na zatwierdzenie przez administratora.</p>'
                . '<p>Po zatwierdzeniu konta będziesz mógł się zalogować do panelu AssetFix AI.</p>',
            'Cześć ' . $firstName . "!\n\n"
                . "Dziękujemy za rejestrację w AssetFix AI. Twoje konto zostało utworzone i oczekuje na zatwierdzenie przez administratora.\n\n"
                . 'Po zatwierdzeniu konta będziesz mógł się zalogować do panelu AssetFix AI.',
            'Nie udało się wysłać e-maila powitalnego.',
        );
    }

    public function sendPasswordResetEmail(string $recipientEmail, string $firstName, string $resetUrl): void
    {
        $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
        $safeResetUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

        $this->sendHtmlMessage(
            $recipientEmail,
            'Resetowanie hasła w AssetFix AI',
            '<p>Cześć ' . $safeFirstName . '!</p>'
                . '<p>Otrzymaliśmy prośbę o zmianę hasła do Twojego konta AssetFix AI. Kliknij poniższy link, aby ustawić nowe hasło:</p>'
                . '<p><a href="' . $safeResetUrl . '">' . $safeResetUrl . '</a></p>'
                . '<p>Link jest jednorazowy i wygasa po godzinie. Jeśli to nie Ty prosiłeś o zmianę hasła, zignoruj tę wiadomość.</p>',
            'Cześć ' . $firstName . "!\n\n"
                . "Otrzymaliśmy prośbę o zmianę hasła do Twojego konta AssetFix AI. Otwórz poniższy link, aby ustawić nowe hasło:\n"
                . $resetUrl . "\n\n"
                . "Link jest jednorazowy i wygasa po godzinie. Jeśli to nie Ty prosiłeś o zmianę hasła, zignoruj tę wiadomość.\n",
            'Nie udało się wysłać e-maila resetowania hasła.',
        );
    }

    public function sendAccountRejectedEmail(string $recipientEmail, string $firstName, string $reason): void
    {
        $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
        $safeReason = nl2br(htmlspecialchars($reason, ENT_QUOTES, 'UTF-8'));

        $this->sendHtmlMessage(
            $recipientEmail,
            'Twoje konto AssetFix AI nie zostało aktywowane',
            '<p>Cześć ' . $safeFirstName . '!</p>'
                . '<p>Twoje zgłoszenie rejestracji konta w AssetFix AI zostało odrzucone przez administratora.</p>'
                . '<p><strong>Powód odrzucenia:</strong><br>' . $safeReason . '</p>'
                . '<p>Nie możesz zalogować się na to konto. Jeśli uważasz, że to pomyłka, skontaktuj się z administratorem systemu.</p>',
            'Cześć ' . $firstName . "!\n\n"
                . "Twoje zgłoszenie rejestracji konta w AssetFix AI zostało odrzucone przez administratora.\n\n"
                . "Powód odrzucenia:\n" . $reason . "\n\n"
                . "Nie możesz zalogować się na to konto. Jeśli uważasz, że to pomyłka, skontaktuj się z administratorem systemu.\n",
            'Nie udało się wysłać e-maila o odrzuceniu konta.',
        );
    }

    public function sendAccountActivatedEmail(
        string $recipientEmail,
        string $firstName,
        string $roleName,
        ?string $companyName = null,
    ): void {
        $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
        $safeRole = htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8');
        $companyHtml = '';
        $companyAlt = '';

        if ($companyName !== null && $companyName !== '') {
            $safeCompany = htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8');
            $companyHtml = '<p><strong>Przypisana firma:</strong> ' . $safeCompany . '</p>';
            $companyAlt = 'Przypisana firma: ' . $companyName . "\n";
        }

        $this->sendHtmlMessage(
            $recipientEmail,
            'Twoje konto AssetFix AI zostało aktywowane',
            '<p>Cześć ' . $safeFirstName . '!</p>'
                . '<p>Twoje konto w AssetFix AI zostało aktywowane.</p>'
                . '<p><strong>Rola w systemie:</strong> ' . $safeRole . '</p>'
                . $companyHtml
                . '<p>Możesz już zalogować się do panelu AssetFix AI.</p>',
            'Cześć ' . $firstName . "!\n\n"
                . "Twoje konto w AssetFix AI zostało aktywowane.\n\n"
                . 'Rola w systemie: ' . $roleName . "\n"
                . $companyAlt
                . "Możesz już zalogować się do panelu AssetFix AI.\n",
            'Nie udało się wysłać e-maila o aktywacji konta.',
        );
    }

    public function sendTicketStatusChangedEmail(
        string $recipientEmail,
        string $firstName,
        int $ticketId,
        string $ticketTitle,
        string $oldStatusLabel,
        string $newStatusLabel,
        ?string $note,
        string $changedByName,
    ): void {
        $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars($ticketTitle, ENT_QUOTES, 'UTF-8');
        $safeOldStatus = htmlspecialchars($oldStatusLabel, ENT_QUOTES, 'UTF-8');
        $safeNewStatus = htmlspecialchars($newStatusLabel, ENT_QUOTES, 'UTF-8');
        $safeChangedBy = htmlspecialchars($changedByName, ENT_QUOTES, 'UTF-8');
        $ticketUrl = $this->appUrl() . '/tickets/' . $ticketId;
        $safeTicketUrl = htmlspecialchars($ticketUrl, ENT_QUOTES, 'UTF-8');

        $noteHtml = '';
        $noteAlt = '';
        if ($note !== null && trim($note) !== '') {
            $noteHtml = '<p><strong>Notatka serwisowa:</strong><br>'
                . nl2br(htmlspecialchars($note, ENT_QUOTES, 'UTF-8'))
                . '</p>';
            $noteAlt = "Notatka serwisowa:\n" . $note . "\n\n";
        }

        $this->sendHtmlMessage(
            $recipientEmail,
            'Zmiana statusu zgłoszenia #WO-' . $ticketId . ': ' . $newStatusLabel,
            '<p>Cześć ' . $safeFirstName . '!</p>'
                . '<p>Status Twojego zgłoszenia <strong>#WO-' . $ticketId . ' – ' . $safeTitle . '</strong> został zmieniony.</p>'
                . '<p><strong>Status:</strong> ' . $safeOldStatus . ' &rarr; ' . $safeNewStatus . '</p>'
                . '<p><strong>Zmienił(a):</strong> ' . $safeChangedBy . '</p>'
                . $noteHtml
                . '<p><a href="' . $safeTicketUrl . '">Zobacz zgłoszenie w AssetFix AI</a></p>',
            'Cześć ' . $firstName . "!\n\n"
                . 'Status Twojego zgłoszenia #WO-' . $ticketId . ' – ' . $ticketTitle . " został zmieniony.\n\n"
                . 'Status: ' . $oldStatusLabel . ' -> ' . $newStatusLabel . "\n"
                . 'Zmienił(a): ' . $changedByName . "\n\n"
                . $noteAlt
                . 'Zobacz zgłoszenie w AssetFix AI: ' . $ticketUrl . "\n",
            'Nie udało się wysłać e-maila o zmianie statusu zgłoszenia.',
        );
    }

    /**
     * @param array<int, array{label: string, date: string}> $dueItems
     */
    public function sendInspectionReminderEmail(
        string $recipientEmail,
        string $firstName,
        int $assetId,
        string $assetName,
        string $serialNumber,
        ?string $clientName,
        array $dueItems,
        int $daysUntil,
    ): void {
        $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
        $safeAssetName = htmlspecialchars($assetName, ENT_QUOTES, 'UTF-8');
        $safeSerialNumber = htmlspecialchars($serialNumber, ENT_QUOTES, 'UTF-8');
        $assetUrl = $this->appUrl() . '/assets/' . $assetId;
        $safeAssetUrl = htmlspecialchars($assetUrl, ENT_QUOTES, 'UTF-8');

        $greetingHtml = trim($firstName) !== ''
            ? '<p>Cześć ' . $safeFirstName . '!</p>'
            : '<p>Cześć!</p>';
        $greetingAlt = trim($firstName) !== ''
            ? 'Cześć ' . $firstName . "!\n\n"
            : "Cześć!\n\n";

        $clientHtml = '';
        $clientAlt = '';
        if ($clientName !== null && trim($clientName) !== '') {
            $safeClientName = htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8');
            $clientHtml = '<p><strong>Klient:</strong> ' . $safeClientName . '</p>';
            $clientAlt = 'Klient: ' . $clientName . "\n";
        }

        $itemsListHtml = '';
        $itemsListAlt = '';
        foreach ($dueItems as $item) {
            $safeLabel = htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8');
            $safeDate = htmlspecialchars($item['date'], ENT_QUOTES, 'UTF-8');
            $itemsListHtml .= '<li><strong>' . $safeLabel . ':</strong> ' . $safeDate . '</li>';
            $itemsListAlt .= '- ' . $item['label'] . ': ' . $item['date'] . "\n";
        }

        $this->sendHtmlMessage(
            $recipientEmail,
            'Przypomnienie o terminie: ' . $assetName . ' (za ' . $daysUntil . ' dni)',
            $greetingHtml
                . '<p>Przypominamy, że za ' . $daysUntil . ' dni upływa termin dla maszyny '
                . '<strong>' . $safeAssetName . '</strong> (nr seryjny: ' . $safeSerialNumber . ').</p>'
                . $clientHtml
                . '<ul>' . $itemsListHtml . '</ul>'
                . '<p><a href="' . $safeAssetUrl . '">Zobacz kartę maszyny w AssetFix AI</a></p>',
            $greetingAlt
                . 'Przypominamy, że za ' . $daysUntil . ' dni upływa termin dla maszyny '
                . $assetName . ' (nr seryjny: ' . $serialNumber . ").\n\n"
                . $clientAlt
                . $itemsListAlt
                . "\nZobacz kartę maszyny w AssetFix AI: " . $assetUrl . "\n",
            'Nie udało się wysłać e-maila z przypomnieniem o przeglądzie.',
        );
    }

    private function sendHtmlMessage(
        string $recipientEmail,
        string $subject,
        string $htmlBody,
        string $altBody,
        string $failureMessage,
    ): void {
        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->Host = $this->host;
            $mailer->Port = $this->port;
            $mailer->SMTPAuth = false;
            $mailer->Timeout = 5;
            $mailer->CharSet = PHPMailer::CHARSET_UTF8;
            $mailer->Encoding = PHPMailer::ENCODING_BASE64;
            $mailer->setFrom($this->from, 'AssetFix AI');
            $mailer->addAddress($recipientEmail);
            $mailer->Subject = $subject;
            $mailer->isHTML(true);
            $mailer->Body = $htmlBody;
            $mailer->AltBody = $altBody;
            $mailer->send();
        } catch (PHPMailerException $exception) {
            throw new RuntimeException($failureMessage, 0, $exception);
        } finally {
            $mailer->smtpClose();
        }
    }

    private function appUrl(): string
    {
        return rtrim(self::env('APP_URL', 'http://localhost:8080'), '/');
    }

    private static function env(string $key, string $default): string
    {
        foreach ([getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null] as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return $default;
    }
}
