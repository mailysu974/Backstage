<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\AuthRepository;

final class AuthService
{
    public function __construct(private AuthRepository $repository)
    {
    }

    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->repository->findForLogin(strtolower(trim($email)));
        if ($user === null || !(bool) $user['is_active']) {
            return null;
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }
}
