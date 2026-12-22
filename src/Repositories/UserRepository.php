<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Abstracts\AbstractRepository;
use App\Entities\User;

final class UserRepository extends AbstractRepository
{
    public function findByEmail(string $email): ?User
    {
        $query = $this->DB->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $query->execute([$email]);
        return $query->fetchObject(User::class) ?: null;
    }
}
