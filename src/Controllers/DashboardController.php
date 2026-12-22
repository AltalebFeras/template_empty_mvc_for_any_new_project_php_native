<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Abstracts\AbstractController;
use App\Services\Route;

final class DashboardController extends AbstractController
{
    #[Route('/dashboard', methods: ['GET'], access: 'login')]
    public function index(): void
    {
        $this->render('dashboard/dashboard', [
            'firstName' => $_SESSION['firstName'] ?? 'Utilisateur',
            'role' => $_SESSION['role'],
        ]);
    }

    #[Route('/dashboard/admin', methods: ['GET'], access: 'admin')]
    public function admin(): void
    {
        $this->render('dashboard/admin');
    }
}
