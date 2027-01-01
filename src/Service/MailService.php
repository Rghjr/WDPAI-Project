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
        $body = t('mail.welcome.body');
        $followUp = t('mail.welcome.follow_up');

        $this->sendHtmlMessage(
            $recipientEmail,
            t('mail.welcome.subject', ['name' => $firstName]),
            '<p>' . t('mail.greeting', ['name' => $safeFirstName]) . '</p>'
                . '<p>' . $body . '</p>'
                . '<p>' . $followUp . '</p>',
            t('mail.greeting', ['name' => $firstName]) . "\n\n"
                . $body . "\n\n"
                . $followUp,
            'Nie udało się wysłać e-maila powitalnego.',
        );
    }

    public function sendPasswordResetEmail(string $recipientEmail, string $firstName, string $resetUrl): void
    {
        $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
        $safeResetUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
        $notice = t('mail.password_reset.notice');

        $this->sendHtmlMessage(
            $recipientEmail,
            t('mail.password_reset.subject'),
            '<p>' . t('mail.greeting', ['name' => $safeFirstName]) . '</p>'
                . '<p>' . t('mail.password_reset.body_html') . '</p>'
                . '<p><a href="' . $safeResetUrl . '">' . $safeResetUrl . '</a></p>'
                . '<p>' . $notice . '</p>',
            t('mail.greeting', ['name' => $firstName]) . "\n\n"
                . t('mail.password_reset.body_plain') . "\n"
                . $resetUrl . "\n\n"
                . $notice . "\n",
            'Nie udało się wysłać e-maila resetowania hasła.',
        );
    }

    public function sendAccountRejectedEmail(string $recipientEmail, string $firstName, string $reason): void
    {
        $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
        $safeReason = nl2br(htmlspecialchars($reason, ENT_QUOTES, 'UTF-8'));
        $body = t('mail.account_rejected.body');
        $reasonLabel = t('mail.account_rejected.reason_label');
        $notice = t('mail.account_rejected.notice');

        $this->sendHtmlMessage(
            $recipientEmail,
            t('mail.account_rejected.subject'),
            '<p>' . t('mail.greeting', ['name' => $safeFirstName]) . '</p>'
                . '<p>' . $body . '</p>'
                . '<p><strong>' . $reasonLabel . '</strong><br>' . $safeReason . '</p>'
                . '<p>' . $notice . '</p>',
            t('mail.greeting', ['name' => $firstName]) . "\n\n"
                . $body . "\n\n"
                . $reasonLabel . "\n" . $reason . "\n\n"
                . $notice . "\n",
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
        $body = t('mail.account_activated.body');
        $roleLabel = t('mail.account_activated.role_label');
        $companyLabel = t('mail.account_activated.company_label');
        $notice = t('mail.account_activated.notice');
        $companyHtml = '';
        $companyAlt = '';

        if ($companyName !== null && $companyName !== '') {
            $safeCompany = htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8');
            $companyHtml = '<p><strong>' . $companyLabel . '</strong> ' . $safeCompany . '</p>';
            $companyAlt = $companyLabel . ' ' . $companyName . "\n";
        }

        $this->sendHtmlMessage(
            $recipientEmail,
            t('mail.account_activated.subject'),
            '<p>' . t('mail.greeting', ['name' => $safeFirstName]) . '</p>'
                . '<p>' . $body . '</p>'
                . '<p><strong>' . $roleLabel . '</strong> ' . $safeRole . '</p>'
                . $companyHtml
                . '<p>' . $notice . '</p>',
            t('mail.greeting', ['name' => $firstName]) . "\n\n"
                . $body . "\n\n"
                . $roleLabel . ' ' . $roleName . "\n"
                . $companyAlt
                . $notice . "\n",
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
        $statusLabel = t('mail.ticket_status.status_label');
        $changedByLabel = t('mail.ticket_status.changed_by_label');
        $noteLabel = t('mail.ticket_status.note_label');
        $linkLabel = t('mail.ticket_status.link');
        $introHtml = t('mail.ticket_status.body_html', [
            'id' => $ticketId,
            'title' => $safeTitle,
        ]);
        $introPlain = t('mail.ticket_status.body_plain', [
            'id' => $ticketId,
            'title' => $ticketTitle,
        ]);

        $noteHtml = '';
        $noteAlt = '';
        if ($note !== null && trim($note) !== '') {
            $noteHtml = '<p><strong>' . $noteLabel . '</strong><br>'
                . nl2br(htmlspecialchars($note, ENT_QUOTES, 'UTF-8'))
                . '</p>';
            $noteAlt = $noteLabel . "\n" . $note . "\n\n";
        }

        $this->sendHtmlMessage(
            $recipientEmail,
            t('mail.ticket_status.subject', ['id' => $ticketId, 'status' => $newStatusLabel]),
            '<p>' . t('mail.greeting', ['name' => $safeFirstName]) . '</p>'
                . '<p>' . $introHtml . '</p>'
                . '<p><strong>' . $statusLabel . '</strong> ' . $safeOldStatus . ' &rarr; ' . $safeNewStatus . '</p>'
                . '<p><strong>' . $changedByLabel . '</strong> ' . $safeChangedBy . '</p>'
                . $noteHtml
                . '<p><a href="' . $safeTicketUrl . '">' . $linkLabel . '</a></p>',
            t('mail.greeting', ['name' => $firstName]) . "\n\n"
                . $introPlain . "\n\n"
                . $statusLabel . ' ' . $oldStatusLabel . ' -> ' . $newStatusLabel . "\n"
                . $changedByLabel . ' ' . $changedByName . "\n\n"
                . $noteAlt
                . $linkLabel . ': ' . $ticketUrl . "\n",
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
        $linkLabel = t('mail.inspection.link');

        $greetingHtml = trim($firstName) !== ''
            ? '<p>' . t('mail.greeting', ['name' => $safeFirstName]) . '</p>'
            : '<p>' . t('mail.greeting_generic') . '</p>';
        $greetingAlt = trim($firstName) !== ''
            ? t('mail.greeting', ['name' => $firstName]) . "\n\n"
            : t('mail.greeting_generic') . "\n\n";

        $clientHtml = '';
        $clientAlt = '';
        if ($clientName !== null && trim($clientName) !== '') {
            $safeClientName = htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8');
            $clientLabel = t('mail.inspection.client_label');
            $clientHtml = '<p><strong>' . $clientLabel . '</strong> ' . $safeClientName . '</p>';
            $clientAlt = $clientLabel . ' ' . $clientName . "\n";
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
            t('mail.inspection.subject', ['asset' => $assetName, 'days' => $daysUntil]),
            $greetingHtml
                . '<p>' . t('mail.inspection.body_html', [
                    'asset' => $safeAssetName,
                    'serial' => $safeSerialNumber,
                    'days' => $daysUntil,
                ]) . '</p>'
                . $clientHtml
                . '<ul>' . $itemsListHtml . '</ul>'
                . '<p><a href="' . $safeAssetUrl . '">' . $linkLabel . '</a></p>',
            $greetingAlt
                . t('mail.inspection.body_plain', [
                    'asset' => $assetName,
                    'serial' => $serialNumber,
                    'days' => $daysUntil,
                ]) . "\n\n"
                . $clientAlt
                . $itemsListAlt
                . "\n" . $linkLabel . ': ' . $assetUrl . "\n",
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
