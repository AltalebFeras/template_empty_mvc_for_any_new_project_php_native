<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Abstracts\AbstractController;

final class DashboardController extends AbstractController
{
    public function index(): void
    {
        $this->render('dashboard/dashboard', [
            'firstName' => $_SESSION['firstName'] ?? 'Utilisateur',
            'role' => $_SESSION['role'],
        ]);
    }

    public function admin(): void
    {
        $this->render('dashboard/admin');
    }
}
