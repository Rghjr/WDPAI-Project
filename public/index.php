<?php

declare(strict_types=1);

use App\Controller\ApiController;
use App\Controller\AppController;
use App\Controller\AssetController;
use App\Controller\CategoryController;
use App\Controller\ClientController;
use App\Controller\DefaultController;
use App\Controller\DiagnosticController;
use App\Controller\DispatchController;
use App\Controller\LanguageController;
use App\Controller\SecurityController;
use App\Controller\TicketController;
use App\Controller\UserController;
use App\Database;
use App\Repository\AiSuggestionRepository;
use App\Repository\AssetCategoryRepository;
use App\Repository\AssetRepository;
use App\Repository\CertificateRepository;
use App\Repository\ClientRepository;
use App\Repository\LoginAttemptRepository;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\TicketInterestRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Routing;
use App\Service\LoginThrottle;
use App\Service\MailService;
use App\Service\OllamaClient;
use App\Service\OllamaService;
use App\Service\PasswordResetService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.gc_maxlifetime', (string) AppController::REMEMBER_ME_LIFETIME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    if (!empty($_SESSION['remember_me']) && !empty($_SESSION['user_id'])) {
        $cookieParameters = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + AppController::REMEMBER_ME_LIFETIME,
            'path' => $cookieParameters['path'],
            'domain' => $cookieParameters['domain'],
            'secure' => $cookieParameters['secure'],
            'httponly' => $cookieParameters['httponly'],
            'samesite' => $cookieParameters['samesite'] ?? 'Lax',
        ]);
    }
}

$database = Database::getConnection();
$ticketRepository = new TicketRepository($database);
$ticketInterestRepository = new TicketInterestRepository($database);
$assetRepository = new AssetRepository($database);
$userRepository = new UserRepository($database);
$clientRepository = new ClientRepository($database);
$certificateRepository = new CertificateRepository($database);
$assetCategoryRepository = new AssetCategoryRepository($database);
$loginThrottle = new LoginThrottle(new LoginAttemptRepository($database));
$mailService = new MailService();
$passwordResetService = new PasswordResetService(
    $userRepository,
    new PasswordResetTokenRepository($database),
    $mailService,
);
$aiSuggestionRepository = new AiSuggestionRepository($database);
$ollamaService = new OllamaService(
    new OllamaClient(),
    $ticketRepository,
    $assetRepository,
    $aiSuggestionRepository,
);

$routing = new Routing();

$routing->register(
    ApiController::class,
    static fn (): ApiController => new ApiController(
        $userRepository,
        $ticketRepository,
        $ollamaService,
    ),
);
$routing->register(
    DefaultController::class,
    static fn (): DefaultController => new DefaultController($ticketRepository, $assetRepository, $userRepository),
);
$routing->register(
    TicketController::class,
    static fn (): TicketController => new TicketController(
        $ticketRepository,
        $assetRepository,
        $ticketInterestRepository,
        userRepository: $userRepository,
        mailService: $mailService,
        aiSuggestionRepository: $aiSuggestionRepository,
    ),
);
$routing->register(
    AssetController::class,
    static fn (): AssetController => new AssetController($assetRepository),
);
$routing->register(
    UserController::class,
    static fn (): UserController => new UserController(
        $userRepository,
        mailService: $mailService,
        clientRepository: $clientRepository,
        certificateRepository: $certificateRepository,
    ),
);
$routing->register(
    ClientController::class,
    static fn (): ClientController => new ClientController($clientRepository),
);
$routing->register(
    CategoryController::class,
    static fn (): CategoryController => new CategoryController($assetCategoryRepository),
);
$routing->register(
    SecurityController::class,
    static fn (): SecurityController => new SecurityController(
        $userRepository,
        mailService: $mailService,
        loginThrottle: $loginThrottle,
        passwordResetService: $passwordResetService,
    ),
);
$routing->register(
    DispatchController::class,
    static fn (): DispatchController => new DispatchController($assetRepository, $userRepository, $ticketRepository),
);
$routing->register(
    DiagnosticController::class,
    static fn (): DiagnosticController => new DiagnosticController($ticketRepository, $assetRepository),
);
$routing->register(
    LanguageController::class,
    static fn (): LanguageController => new LanguageController(),
);

// Strona główna (Pulpit operacyjny)
$routing->get('/', DefaultController::class, 'index');

// Moduł Zgłoszeń i Awarie (TicketController)
$routing->get('/tickets', TicketController::class, 'index');
$routing->get('/tickets/add', TicketController::class, 'add');
$routing->post('/tickets/add', TicketController::class, 'store');
$routing->get('/tickets/{id}', TicketController::class, 'show');
$routing->post('/tickets/{id}', TicketController::class, 'updateStatus');
$routing->post('/tickets/{id}/photos', TicketController::class, 'uploadPhotos');
$routing->get('/tickets/{id}/photos/{photoId}', TicketController::class, 'showPhoto');
$routing->post('/tickets/{id}/priority', TicketController::class, 'updatePriority');
$routing->post('/tickets/{id}/interest', TicketController::class, 'toggleInterest');
$routing->post('/tickets/{id}/assign', TicketController::class, 'assignTechnician');
$routing->post('/tickets/{id}/visit', TicketController::class, 'updateVisit');
$routing->post('/tickets/{id}/arrive', TicketController::class, 'arrive');
$routing->post('/api/tickets/{id}/diagnose', ApiController::class, 'diagnose');

// Moduł EAM – Park Maszynowy i Paszport Techniczny (AssetController)
$routing->get('/assets', AssetController::class, 'index');
$routing->get('/assets/add', AssetController::class, 'add');
$routing->post('/assets', AssetController::class, 'store');
$routing->get('/assets/{id}/review', AssetController::class, 'review');
$routing->post('/assets/{id}/review', AssetController::class, 'handleReview');
$routing->get('/assets/{id}', AssetController::class, 'show');

// Moduł Centrum Dyspozytorskiego, Mapy GIS i Harmonogramów UR (DispatchController)
$routing->get('/map', DispatchController::class, 'map');
$routing->get('/api/map/markers', DispatchController::class, 'mapMarkers');
$routing->get('/schedule', DispatchController::class, 'schedule');
$routing->get('/maintenance', DispatchController::class, 'schedule');

// Moduł Predykcyjnej Analityki i Smart Diagnosis AI (DiagnosticController)
$routing->get('/diagnostics', DiagnosticController::class, 'index');

// Moduł Użytkowników, Kwalifikacji i Auth (UserController)
$routing->get('/api/users', ApiController::class, 'users');
$routing->patch('/api/users/{id}/block', ApiController::class, 'block');
$routing->patch('/api/users/{id}/status', ApiController::class, 'status');
$routing->delete('/api/users/{id}', ApiController::class, 'delete');
$routing->get('/admin/users', UserController::class, 'index');
$routing->get('/admin/users/{id}', UserController::class, 'show');
$routing->post('/admin/users/{id}/activate', UserController::class, 'activate');
$routing->post('/admin/users/{id}/reject', UserController::class, 'reject');
$routing->post('/admin/users/{id}/certificates', UserController::class, 'assignCertificate');
$routing->post('/admin/users/{id}/certificates/{certificateId}/delete', UserController::class, 'deleteCertificate');
$routing->get('/profile', UserController::class, 'profile');
$routing->post('/profile/base-coordinates', UserController::class, 'updateBaseLocation');

// Moduł Firm Klientów (ClientController)
$routing->get('/clients', ClientController::class, 'index');
$routing->get('/clients/add', ClientController::class, 'add');
$routing->post('/clients/add', ClientController::class, 'store');
$routing->get('/clients/{id}/edit', ClientController::class, 'edit');
$routing->post('/clients/{id}/edit', ClientController::class, 'update');

// Moduł Kategorii Maszyn (CategoryController)
$routing->get('/categories', CategoryController::class, 'index');
$routing->get('/categories/add', CategoryController::class, 'add');
$routing->post('/categories/add', CategoryController::class, 'store');

// Moduł uwierzytelniania i sesji (SecurityController)
$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'login');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'register');
$routing->get('/forgot-password', SecurityController::class, 'forgotPassword');
$routing->post('/forgot-password', SecurityController::class, 'forgotPassword');
$routing->get('/reset-password', SecurityController::class, 'resetPassword');
$routing->post('/reset-password', SecurityController::class, 'resetPassword');
$routing->post('/logout', SecurityController::class, 'logout');
$routing->get('/lang/{code}', LanguageController::class, 'change');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

// Obsługa błędnych adresów (Odpowiedź 404)
if (!$routeFound) {
    http_response_code(404);
    (new DefaultController($ticketRepository, $assetRepository, $userRepository))->notFound();
}
