<?php

declare(strict_types=1);

namespace App\Test;

use App\Model\TicketPriority;
use App\Service\BaseLocationService;
use App\Service\ClientValidationService;
use App\Service\PriorityChangeService;
use App\Service\TicketPhotoService;
use App\Service\ValidationService;
use App\Service\VisitScheduleService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LanguageTests extends TestCase
{
    private mixed $originalSession = null;
    private bool $hadSession = false;

    protected function setUp(): void
    {
        $this->hadSession = isset($_SESSION);
        $this->originalSession = $_SESSION ?? null;
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        if ($this->hadSession) {
            $_SESSION = $this->originalSession;
        } else {
            unset($_SESSION);
        }
    }

    #[Test]
    public function defaultsToPolishCatalog(): void
    {
        $this->assertSame('pl', currentLanguage());
        $this->assertSame('Pulpit', t('nav.dashboard'));
        $this->assertSame('Logowanie do systemu AssetFix AI', t('page_title.login'));
    }

    #[Test]
    public function usesEnglishCatalogFromSession(): void
    {
        $_SESSION['lang'] = 'en';

        $this->assertSame('en', currentLanguage());
        $this->assertSame('Dashboard', t('nav.dashboard'));
        $this->assertSame('Log in to AssetFix AI', t('page_title.login'));
    }

    #[Test]
    public function fallsBackToPolishForUnsupportedSessionLanguage(): void
    {
        $_SESSION['lang'] = 'de';

        $this->assertSame('pl', currentLanguage());
        $this->assertSame('Pulpit', t('nav.dashboard'));
    }

    #[Test]
    public function validationMessagesUsePolishByDefault(): void
    {
        $validator = new ValidationService();
        $errors = $validator->validate(
            ['email' => ''],
            ['email' => ['required']],
        );

        $this->assertSame(['Pole "E-mail" jest wymagane.'], $errors['email']);
    }

    #[Test]
    public function validationMessagesUseEnglishCatalogWithPlaceholders(): void
    {
        $_SESSION['lang'] = 'en';

        $validator = new ValidationService();
        $errors = $validator->validate(
            [
                'email' => '',
                'password' => 'abc',
                'password_confirm' => 'xyz',
            ],
            [
                'email' => ['required'],
                'password' => ['minLength:8'],
                'password_confirm' => ['matches:password'],
            ],
        );

        $this->assertSame(['Field "E-mail" is required.'], $errors['email']);
        $this->assertSame(['Field "Password" must be at least 8 characters long.'], $errors['password']);
        $this->assertSame(['Field "Password confirmation" must match field "Password".'], $errors['password_confirm']);
    }

    #[Test]
    public function catalogsShareTheSameKeys(): void
    {
        $polish = require dirname(__DIR__, 2) . '/lang/pl.php';
        $english = require dirname(__DIR__, 2) . '/lang/en.php';

        $this->assertSame(array_keys($polish), array_keys($english));
    }

    #[Test]
    public function ticketAssetClientAndVisitMessagesUseEnglishCatalog(): void
    {
        $_SESSION['lang'] = 'en';

        $clientErrors = (new ClientValidationService())->validate([
            'name' => '',
            'address' => '',
            'city' => '',
            'latitude' => '91',
            'longitude' => '181',
        ])['errors'];

        $this->assertSame('Company name is required and may have at most 150 characters.', $clientErrors['name']);
        $this->assertSame('Address is required and may have at most 200 characters.', $clientErrors['address']);
        $this->assertSame('City is required and may have at most 100 characters.', $clientErrors['city']);
        $this->assertSame('Enter a latitude between -90 and 90.', $clientErrors['latitude']);
        $this->assertSame('Enter a longitude between -180 and 180.', $clientErrors['longitude']);

        $this->assertSame('Select an approved machine belonging to your company.', t('validation.ticket.asset_own_company'));
        $this->assertSame('Select a valid urgency level.', t('validation.ticket.priority_level'));
        $this->assertSame('Ticket title is required and may have at most 120 characters.', t('validation.ticket.title'));
        $this->assertSame('Setting the status to "Closed" or "Resolved" requires a note.', t('validation.ticket.final_status_note'));

        $this->assertSame('Select a client that exists in the database.', t('validation.asset.client'));
        $this->assertSame('Production year must be between 1950 and 2100.', t('validation.asset.production_year'));

        $this->assertSame('Visit time can only be changed on active tickets.', t('validation.visit.active_only'));
        $this->assertSame('The visit time conflicts with another visit by this technician — visits cannot overlap or touch.', t('validation.visit.conflict'));
    }

    #[Test]
    public function ticketAndVisitServicesThrowEnglishCatalogMessages(): void
    {
        $_SESSION['lang'] = 'en';

        try {
            (new VisitScheduleService())->parseStart('2026-02-31T10:00');
            $this->fail('Expected invalid visit start to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Invalid visit start time.', $exception->getMessage());
        }

        try {
            (new VisitScheduleService())->parseDuration('0');
            $this->fail('Expected invalid visit duration to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Visit duration must be an integer greater than zero.', $exception->getMessage());
        }

        try {
            (new PriorityChangeService())->validate(TicketPriority::HIGH, TicketPriority::HIGH, 'Reason');
            $this->fail('Expected the same priority to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('The new priority must differ from the current one.', $exception->getMessage());
        }

        try {
            (new TicketPhotoService())->validateUploads([], TicketPhotoService::MAX_FILES);
            $this->fail('Expected the photo limit to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('A ticket may contain at most 3 photos.', $exception->getMessage());
        }
    }

    #[Test]
    public function baseLocationMessagesUseSelectedCatalog(): void
    {
        $service = new BaseLocationService();

        $polish = $service->validate(['latitude' => '', 'longitude' => '181']);
        $this->assertSame('Szerokość geograficzna jest wymagana.', $polish['errors']['latitude']);
        $this->assertSame('Długość geograficzna musi mieścić się w zakresie od -180 do 180.', $polish['errors']['longitude']);

        $_SESSION['lang'] = 'en';

        $english = $service->validate(['latitude' => 'abc', 'longitude' => '181']);
        $this->assertSame('Latitude must be a number.', $english['errors']['latitude']);
        $this->assertSame('Longitude must be between -180 and 180.', $english['errors']['longitude']);
    }

    #[Test]
    public function jsTranslationsEncodeSafeJsonForHtmlAttribute(): void
    {
        $_SESSION['lang'] = 'en';

        $attribute = jsTranslations([
            'deleteAccountAria' => 'users_js.delete_account_aria',
            'dataReadFailed' => 'map_js.data_read_failed',
        ]);

        $this->assertStringNotContainsString('<', $attribute);
        $this->assertStringNotContainsString('"', $attribute);
        $this->assertSame(
            [
                'deleteAccountAria' => 'Delete account :name',
                'dataReadFailed' => 'Could not read the map data.',
            ],
            json_decode(html_entity_decode($attribute, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function forbiddenPageTitleUsesSelectedCatalog(): void
    {
        $this->assertSame('Brak dostępu', t('page_title.forbidden'));

        $_SESSION['lang'] = 'en';

        $this->assertSame('Access denied', t('page_title.forbidden'));
    }
}
