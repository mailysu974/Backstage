<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\HttpInputException;
use App\Http\JsonInput;
use App\Http\JsonResponder;
use App\Http\SessionSecurity;
use App\Http\ViewRenderer;
use App\Service\EquipmentService;
use App\Service\ProgramService;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class EquipmentController
{
    public function __construct(
        private EquipmentService $service,
        private ProgramService $programService,
        private ViewRenderer $renderer
    ) {
    }

    public function index(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        return $this->renderer->render($response, 'home', $this->pageData());
    }

    public function webCreate(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        if (!SessionSecurity::hasRole(['ADMIN', 'MANAGER'])) {
            return $this->renderer->render(
                $response,
                'home',
                $this->pageData('Connexion responsable requise pour ajouter du matériel.'),
                403
            );
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $received = $data['csrf'] ?? null;
        if (!SessionSecurity::verifyCsrf($received)) {
            return $this->renderer->render(
                $response,
                'home',
                $this->pageData('Requête refusée : jeton CSRF absent ou invalide.'),
                403
            );
        }

        try {
            $this->service->create($data);
        } catch (InvalidArgumentException $exception) {
            return $this->renderer->render(
                $response,
                'home',
                $this->pageData($exception->getMessage()),
                422
            );
        }

        // Le navigateur recharge ensuite en GET : pas de double POST au rafraîchissement.
        return $response
            ->withHeader('Location', '/')
            ->withStatus(303);
    }

    public function apiIndex(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        // Le contrat du cours demande un tableau JSON, y compris [].
        return JsonResponder::respond($response, $this->service->list());
    }

    public function apiLateReturns(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        return JsonResponder::respond($response, $this->service->lateReturns());
    }

    public function apiProgram(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        return JsonResponder::respond($response, $this->programService->published());
    }

    public function apiShow(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        $equipment = $this->service->get((int) ($args['id'] ?? 0));

        if ($equipment === null) {
            return JsonResponder::respond($response, [
                'error' => 'EQUIPMENT_NOT_FOUND',
                'message' => 'Équipement introuvable.',
            ], 404);
        }

        return JsonResponder::respond($response, $equipment);
    }

    public function apiCreate(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        if (!SessionSecurity::hasRole(['ADMIN', 'MANAGER'])) {
            return JsonResponder::respond($response, [
                'error' => 'FORBIDDEN',
                'message' => 'Réservé aux administrateurs et responsables.',
            ], 403);
        }

        if (!SessionSecurity::verifyCsrf($request->getHeaderLine('X-CSRF-Token'))) {
            return JsonResponder::respond($response, [
                'error' => 'CSRF_FAILED',
                'message' => 'Jeton CSRF absent ou invalide.',
            ], 403);
        }

        try {
            $input = JsonInput::readObject($request);
            $equipment = $this->service->create($input);
        } catch (HttpInputException $exception) {
            return JsonResponder::respond($response, [
                'error' => 'INVALID_REQUEST',
                'message' => $exception->getMessage(),
            ], $exception->status);
        } catch (InvalidArgumentException $exception) {
            return JsonResponder::respond($response, [
                'error' => 'VALIDATION_ERROR',
                'message' => $exception->getMessage(),
            ], 422);
        }

        return JsonResponder::respond($response, $equipment, 201)
            ->withHeader('Location', '/api/equipment/' . $equipment['id']);
    }

    private function pageData(?string $error = null): array
    {
        return [
            'equipment' => $this->service->list(),
            'equipmentSummary' => $this->service->summary(),
            'lateReturns' => $this->service->lateReturns(),
            'program' => $this->programService->published(),
            'error' => $error,
            'csrf' => SessionSecurity::csrfToken(),
            'user' => SessionSecurity::user(),
            'canManage' => SessionSecurity::hasRole(['ADMIN', 'MANAGER']),
        ];
    }
}
