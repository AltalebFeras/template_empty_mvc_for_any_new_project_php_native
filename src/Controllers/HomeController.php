<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Abstracts\AbstractController;
use App\Services\Route;

class HomeController extends AbstractController
{
    #[Route('/', methods: ['GET'], access: 'public')]
    public function displayHomepage(): void
    {
        $this->render('home/home');
    }

    #[Route('/403', methods: ['GET'], access: 'public')]
    public function page403(): void
    {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        $this->render('home/403');
    }

    #[Route('/404', methods: ['GET'], access: 'public')]
    public function page404(): void
    {
        http_response_code(404);
        header('Content-Type: text/html; charset=utf-8');
        $this->render('home/404');
    }

    #[Route('/500', methods: ['GET'], access: 'public')]
    public function page500(): void
    {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        $this->render('home/500');
    }
}
