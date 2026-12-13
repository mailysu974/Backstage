<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonResponder;
use App\Http\SessionSecurity;
use App\Http\ViewRenderer;
use App\Service\AuthService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AuthController
{
    public function __construct(
        private AuthService $service,
        private ViewRenderer $renderer
    ) {
    }

    public function loginForm(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        SessionSecurity::start();
        $error = $_SESSION['login_error'] ?? null;
        unset($_SESSION['login_error']);
        $csrf = SessionSecurity::csrfToken();

        return $this->renderer->render($response, 'login', [
            'error' => is_string($error) ? $error : null,
            'csrf' => $csrf,
            'user' => SessionSecurity::user(),
        ]);
    }

    public function login(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        SessionSecurity::start();
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $csrf = $data['csrf'] ?? null;
        if (!SessionSecurity::verifyCsrf($csrf)) {
            $_SESSION['login_error'] = 'Jeton CSRF invalide.';
            return $response->withHeader('Location', '/login')->withStatus(303);
        }

        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        if (!is_string($email) || !is_string($password)) {
            $_SESSION['login_error'] = 'Identifiants invalides.';
            return $response->withHeader('Location', '/login')->withStatus(303);
        }

        $user = $this->service->authenticate($email, $password);
        if ($user === null) {
            $_SESSION['login_error'] = 'Email ou mot de passe incorrect.';
            return $response->withHeader('Location', '/login')->withStatus(303);
        }

        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        unset($_SESSION['login_error'], $_SESSION['csrf']);
        return $response->withHeader('Location', '/dashboard')->withStatus(303);
    }

    public function logout(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        SessionSecurity::start();
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $csrf = $data['csrf'] ?? null;
        if (!SessionSecurity::verifyCsrf($csrf)) {
            $response->getBody()->write('Requête refusée : jeton CSRF absent ou invalide.');

            return $response
                ->withHeader('Content-Type', 'text/plain; charset=utf-8')
                ->withStatus(403);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        return $response->withHeader('Location', '/login')->withStatus(303);
    }

    public function apiCsrf(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        if (SessionSecurity::user() === null) {
            return JsonResponder::respond($response, [
                'error' => 'FORBIDDEN',
                'message' => 'Connexion requise.',
            ], 403);
        }

        return JsonResponder::respond($response, [
            'csrf' => SessionSecurity::csrfToken(),
        ]);
    }

}
