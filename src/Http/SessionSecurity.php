<?php

declare(strict_types=1);

namespace App\Http;

final class SessionSecurity
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function user(): ?array
    {
        self::start();
        $user = $_SESSION['user'] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function hasRole(array $roles): bool
    {
        $user = self::user();

        return $user !== null
            && in_array((string) ($user['role'] ?? ''), $roles, true);
    }

    public static function csrfToken(): string
    {
        self::start();

        if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(mixed $received): bool
    {
        self::start();
        $expected = $_SESSION['csrf'] ?? null;

        return is_string($received)
            && is_string($expected)
            && hash_equals($expected, $received);
    }
}
