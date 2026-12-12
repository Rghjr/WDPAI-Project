<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepositoryInterface;

final class UserController extends AppController
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
    ) {
    }

    // Trasa zwykła: /admin/users (Panel zarządzania zespołem i uprawnieniami)
    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('users', [
            'pageTitle' => 'Zarządzanie Zespołem i Uprawnieniami',
            'users' => $this->userRepository->findAll(),
            'stats' => $this->userRepository->getStats(),
        ]);
    }

    // Trasa zwykła: /profile (Karta profilowa serwisanta i uprawnienia)
    public function profile(): void
    {
        $this->requireLogin();

        $userId = $_SESSION['user_id'];

        if (!is_int($userId)) {
            $this->redirect('/login');
        }

        $user = $this->userRepository->findById($userId);

        $this->render('profile', [
            'pageTitle' => 'Karta Serwisanta – ' . ($user !== null ? $user->fullName() : 'Profil'),
            'user' => $user,
        ]);
    }
}
