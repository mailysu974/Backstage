<?php

declare(strict_types=1);

namespace App\Repository;

use Medoo\Medoo;

final class AuthRepository
{
    public function __construct(private Medoo $database)
    {
    }

    public function findForLogin(string $email): ?array
    {
        $row = $this->database->get(
            'users',
            ['id', 'first_name', 'last_name', 'email', 'password_hash', 'role', 'is_active'],
            ['email' => $email]
        );

        return is_array($row) ? $row : null;
    }
}
