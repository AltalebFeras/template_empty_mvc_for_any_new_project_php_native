<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Abstracts\AbstractController;

class HomeController extends AbstractController
{
    public function displayHomepage(): void
    {
        $this->render('home/home');
    }

    public function page403(): void
    {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        $this->render('home/403');
    }

    public function page404(): void
    {
        http_response_code(404);
        header('Content-Type: text/html; charset=utf-8');
        $this->render('home/404');
    }

    public function page500(): void
    {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        $this->render('home/500');
    }
}
