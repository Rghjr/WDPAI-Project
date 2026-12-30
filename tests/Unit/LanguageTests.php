<?php

declare(strict_types=1);

namespace App\Test;

use App\Service\ValidationService;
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
}
