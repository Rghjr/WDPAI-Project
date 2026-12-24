<?php

declare(strict_types=1);

namespace App\Service;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class MailService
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
            $mailer->Subject = 'Dziękujemy za rejestrację w AssetFix AI, ' . $firstName . '!';
            $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
            $mailer->isHTML(true);
            $mailer->Body = '<p>Cześć ' . $safeFirstName . '!</p>'
                . '<p>Dziękujemy za rejestrację w AssetFix AI. Twoje konto zostało utworzone i oczekuje na zatwierdzenie przez administratora.</p>'
                . '<p>Po zatwierdzeniu konta będziesz mógł się zalogować do panelu AssetFix AI.</p>';
            $mailer->AltBody = 'Cześć ' . $firstName . "!\n\n"
                . "Dziękujemy za rejestrację w AssetFix AI. Twoje konto zostało utworzone i oczekuje na zatwierdzenie przez administratora.\n\n"
                . 'Po zatwierdzeniu konta będziesz mógł się zalogować do panelu AssetFix AI.';
            $mailer->send();
        } catch (PHPMailerException $exception) {
            throw new RuntimeException('Nie udało się wysłać e-maila powitalnego.', 0, $exception);
        } finally {
            $mailer->smtpClose();
        }
    }

    public function sendPasswordResetEmail(string $recipientEmail, string $firstName, string $resetUrl): void
    {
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
            $mailer->Subject = 'Resetowanie hasła w AssetFix AI';
            $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
            $safeResetUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
            $mailer->isHTML(true);
            $mailer->Body = '<p>Cześć ' . $safeFirstName . '!</p>'
                . '<p>Otrzymaliśmy prośbę o zmianę hasła do Twojego konta AssetFix AI. Kliknij poniższy link, aby ustawić nowe hasło:</p>'
                . '<p><a href="' . $safeResetUrl . '">' . $safeResetUrl . '</a></p>'
                . '<p>Link jest jednorazowy i wygasa po godzinie. Jeśli to nie Ty prosiłeś o zmianę hasła, zignoruj tę wiadomość.</p>';
            $mailer->AltBody = 'Cześć ' . $firstName . "!\n\n"
                . "Otrzymaliśmy prośbę o zmianę hasła do Twojego konta AssetFix AI. Otwórz poniższy link, aby ustawić nowe hasło:\n"
                . $resetUrl . "\n\n"
                . "Link jest jednorazowy i wygasa po godzinie. Jeśli to nie Ty prosiłeś o zmianę hasła, zignoruj tę wiadomość.\n";
            $mailer->send();
        } catch (PHPMailerException $exception) {
            throw new RuntimeException('Nie udało się wysłać e-maila resetowania hasła.', 0, $exception);
        } finally {
            $mailer->smtpClose();
        }
    }

    public function sendAccountRejectedEmail(string $recipientEmail, string $firstName, string $reason): void
    {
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
            $mailer->Subject = 'Twoje konto AssetFix AI nie zostało aktywowane';
            $safeFirstName = htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
            $safeReason = nl2br(htmlspecialchars($reason, ENT_QUOTES, 'UTF-8'));
            $mailer->isHTML(true);
            $mailer->Body = '<p>Cześć ' . $safeFirstName . '!</p>'
                . '<p>Twoje zgłoszenie rejestracji konta w AssetFix AI zostało odrzucone przez administratora.</p>'
                . '<p><strong>Powód odrzucenia:</strong><br>' . $safeReason . '</p>'
                . '<p>Nie możesz zalogować się na to konto. Jeśli uważasz, że to pomyłka, skontaktuj się z administratorem systemu.</p>';
            $mailer->AltBody = 'Cześć ' . $firstName . "!\n\n"
                . "Twoje zgłoszenie rejestracji konta w AssetFix AI zostało odrzucone przez administratora.\n\n"
                . "Powód odrzucenia:\n" . $reason . "\n\n"
                . "Nie możesz zalogować się na to konto. Jeśli uważasz, że to pomyłka, skontaktuj się z administratorem systemu.\n";
            $mailer->send();
        } catch (PHPMailerException $exception) {
            throw new RuntimeException('Nie udało się wysłać e-maila o odrzuceniu konta.', 0, $exception);
        } finally {
            $mailer->smtpClose();
        }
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
