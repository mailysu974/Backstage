<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonInput;
use App\Http\JsonResponder;
use App\Http\SessionSecurity;
use App\Http\ViewRenderer;
use App\Service\PlanningService;
use App\Service\ProgramService;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class PlanningController
{
    public function __construct(
        private PlanningService $service,
        private ProgramService $programService,
        private ViewRenderer $renderer
    ) {
    }

    public function dashboard(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $user = SessionSecurity::user();
        if ($user === null) {
            return $response->withHeader('Location', '/login')->withStatus(303);
        }
        $role = (string) $user['role'];
        $isManager = in_array($role, ['ADMIN', 'MANAGER'], true);

        return $this->renderer->render($response, 'dashboard', [
            'user' => $user,
            'activities' => $isManager ? $this->service->dashboard() : [],
            'missions' => !$isManager ? $this->service->volunteerAssignments((int) $user['id']) : [],
            'csrf' => SessionSecurity::csrfToken(),
            'error' => null,
        ]);
    }

    public function apiAssign(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $denied = $this->authorizeWrite($request, $response);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $input = JsonInput::readObject($request);
            $activityId = filter_var($input['activity_id'] ?? null, FILTER_VALIDATE_INT);
            $userId = filter_var($input['user_id'] ?? null, FILTER_VALIDATE_INT);
            if ($activityId === false || $userId === false) {
                throw new InvalidArgumentException('activity_id et user_id sont obligatoires.');
            }
            $assignment = $this->service->assign((int) $activityId, (int) $userId);
            return JsonResponder::respond($response, $assignment, 201);
        } catch (\App\Http\HttpInputException $exception) {
            return JsonResponder::respond($response, [
                'error' => 'INVALID_REQUEST',
                'message' => $exception->getMessage(),
            ], $exception->status);
        } catch (InvalidArgumentException $exception) {
            $code = str_starts_with($exception->getMessage(), 'ACTIVITY_NOT_FOUND')
                || str_starts_with($exception->getMessage(), 'USER_NOT_FOUND')
                ? 404
                : 422;
            return JsonResponder::respond($response, [
                'error' => $code === 404 ? 'NOT_FOUND' : 'VALIDATION_ERROR',
                'message' => $exception->getMessage(),
            ], $code);
        }
    }

    public function apiUnassign(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        $denied = $this->authorizeWrite($request, $response);
        if ($denied !== null) {
            return $denied;
        }

        try {
            return JsonResponder::respond(
                $response,
                $this->service->unassign((int) ($args['id'] ?? 0))
            );
        } catch (InvalidArgumentException $exception) {
            $notFound = str_ends_with($exception->getMessage(), 'NOT_FOUND');
            return JsonResponder::respond($response, [
                'error' => $notFound ? 'NOT_FOUND' : 'VALIDATION_ERROR',
                'message' => $exception->getMessage(),
            ], $notFound ? 404 : 422);
        }
    }


    public function apiAllocate(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $denied = $this->authorizeWrite($request, $response);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $input = JsonInput::readObject($request);
            $activityId = filter_var($input['activity_id'] ?? null, FILTER_VALIDATE_INT);
            $equipmentId = filter_var($input['equipment_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($activityId === false || $equipmentId === false || $quantity === false) {
                throw new InvalidArgumentException('activity_id, equipment_id et quantity sont obligatoires.');
            }
            $allocation = $this->service->allocate((int) $activityId, (int) $equipmentId, (int) $quantity);
            return JsonResponder::respond($response, $allocation, 201);
        } catch (\App\Http\HttpInputException $exception) {
            return JsonResponder::respond($response, [
                'error' => 'INVALID_REQUEST',
                'message' => $exception->getMessage(),
            ], $exception->status);
        } catch (InvalidArgumentException $exception) {
            $notFound = str_ends_with($exception->getMessage(), 'NOT_FOUND');
            return JsonResponder::respond($response, [
                'error' => $notFound ? 'NOT_FOUND' : 'VALIDATION_ERROR',
                'message' => $exception->getMessage(),
            ], $notFound ? 404 : 422);
        }
    }

    public function apiCancelAllocation(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        $denied = $this->authorizeWrite($request, $response);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $allocation = $this->service->cancelAllocation((int) ($args['id'] ?? 0));
            return JsonResponder::respond($response, $allocation);
        } catch (InvalidArgumentException $exception) {
            $notFound = str_ends_with($exception->getMessage(), 'NOT_FOUND');
            return JsonResponder::respond($response, [
                'error' => $notFound ? 'NOT_FOUND' : 'VALIDATION_ERROR',
                'message' => $exception->getMessage(),
            ], $notFound ? 404 : 422);
        }
    }

    public function apiMarkReady(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        $denied = $this->authorizeWrite($request, $response);
        if ($denied !== null) {
            return $denied;
        }

        try {
            $activity = $this->service->markReady((int) ($args['id'] ?? 0));
            $activity = $this->service->withPreparationState($activity);
            return JsonResponder::respond($response, $activity);
        } catch (InvalidArgumentException $exception) {
            $notFound = str_ends_with($exception->getMessage(), 'NOT_FOUND');
            return JsonResponder::respond($response, [
                'error' => $notFound ? 'NOT_FOUND' : 'VALIDATION_ERROR',
                'message' => $exception->getMessage(),
            ], $notFound ? 404 : 422);
        }
    }

    public function webAssign(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        return $this->runWebAction(
            $request,
            $response,
            '/activities/' . (int) ($args['activityId'] ?? 0),
            function (array $input): array {
                $activityId = (int) ($input['_activity_id'] ?? 0);
                $userId = filter_var($input['user_id'] ?? null, FILTER_VALIDATE_INT);
                if ($userId === false || $userId < 1) {
                    throw new InvalidArgumentException('Choisissez un bénévole à affecter.');
                }
                $this->service->assign($activityId, $userId);
                return ['/activities/' . $activityId, 'Bénévole affecté.'];
            },
            (int) ($args['activityId'] ?? 0)
        );
    }

    public function webUnassign(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        return $this->runWebAction(
            $request,
            $response,
            '/activities',
            function (array $input) use ($args): array {
                $result = $this->service->unassign((int) ($args['id'] ?? 0));
                $activityId = (int) ($result['activity']['id'] ?? 0);
                return ['/activities/' . $activityId, 'Affectation retirée.'];
            }
        );
    }

    public function webAllocate(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        return $this->runWebAction(
            $request,
            $response,
            '/activities/' . (int) ($args['activityId'] ?? 0),
            function (array $input): array {
                $activityId = (int) ($input['_activity_id'] ?? 0);
                $equipmentId = filter_var($input['equipment_id'] ?? null, FILTER_VALIDATE_INT);
                $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);
                if ($equipmentId === false || $equipmentId < 1 || $quantity === false) {
                    throw new InvalidArgumentException('Choisissez le matériel et indiquez une quantité valide.');
                }
                $this->service->allocate($activityId, $equipmentId, $quantity);
                return ['/activities/' . $activityId, 'Matériel réservé.'];
            },
            (int) ($args['activityId'] ?? 0)
        );
    }

    public function webCancelAllocation(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        return $this->runWebAction(
            $request,
            $response,
            '/activities',
            function (array $input) use ($args): array {
                $allocation = $this->service->cancelAllocation((int) ($args['id'] ?? 0));
                $activityId = (int) ($allocation['activity_id'] ?? 0);
                return ['/activities/' . $activityId, 'Réservation de matériel annulée.'];
            }
        );
    }

    public function webMarkReady(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        return $this->runWebAction(
            $request,
            $response,
            '/activities/' . (int) ($args['id'] ?? 0),
            function (array $input) use ($args): array {
                $activityId = (int) ($args['id'] ?? 0);
                $this->service->markReady($activityId);
                return ['/activities/' . $activityId, 'Activité déclarée prête.'];
            }
        );
    }

    private function authorizeWrite(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ?ResponseInterface
    {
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

        return null;
    }

    private function runWebAction(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $fallback,
        callable $action,
        ?int $activityId = null
    ): ResponseInterface {
        SessionSecurity::start();
        if (!SessionSecurity::hasRole(['ADMIN', 'MANAGER'])) {
            $response->getBody()->write('Accès réservé aux administrateurs et responsables.');
            return $response->withStatus(403);
        }

        $input = $request->getParsedBody();
        $input = is_array($input) ? $input : [];
        if (!SessionSecurity::verifyCsrf($input['csrf'] ?? null)) {
            $response->getBody()->write('Jeton CSRF invalide. Rechargez la page puis réessayez.');
            return $response->withStatus(403);
        }
        if ($activityId !== null) {
            $input['_activity_id'] = $activityId;
        }

        try {
            [$location, $message] = $action($input);
        } catch (InvalidArgumentException $exception) {
            $location = $fallback;
            $message = $exception->getMessage();
        }

        $_SESSION['management_flash'] = $message;
        return $response->withHeader('Location', $location)->withStatus(303);
    }
}
