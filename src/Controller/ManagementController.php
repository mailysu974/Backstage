<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\SessionSecurity;
use App\Http\ViewRenderer;
use App\Service\ManagementService;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;

final class ManagementController
{
    public function __construct(
        private ManagementService $service,
        private ViewRenderer $renderer
    ) {
    }

    public function form(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        $denied = $this->authorize($response);
        if ($denied !== null) {
            return $denied;
        }

        $resource = (string) ($args['resource'] ?? '');
        if (!in_array($resource, ['events', 'activities', 'volunteers', 'equipment', 'incidents'], true)) {
            return $response->withStatus(404);
        }
        $id = isset($args['id']) ? (int) $args['id'] : null;
        $item = $id === null ? null : $this->service->get($resource, $id);
        if ($id !== null && $item === null) {
            return $response->withStatus(404);
        }

        $fields = $this->service->fields($resource);
        foreach ($fields as &$field) {
            if (isset($field['source'])) {
                $field['choices'] = $this->service->options($field['source']);
            }
        }
        unset($field);

        SessionSecurity::start();
        $old = $_SESSION['management_form_old'] ?? [];
        if (($old['resource'] ?? null) !== $resource || ($old['id'] ?? null) !== $id) {
            $old = [];
        }
        unset($_SESSION['management_form_old']);
        $flash = $_SESSION['management_flash'] ?? null;
        unset($_SESSION['management_flash']);
        $selectedVolunteerIds = $resource === 'activities' && $id !== null
            ? $this->service->selectedVolunteerIds($id)
            : [];
        if (isset($old['values']['volunteer_ids']) && is_array($old['values']['volunteer_ids'])) {
            $selectedVolunteerIds = array_map('intval', $old['values']['volunteer_ids']);
        }

        return $this->renderer->render($response, 'management-form', [
            'resource' => $resource,
            'resourcePath' => $this->resourcePath($resource),
            'savePath' => '/manage/' . rawurlencode($resource)
                . ($item === null ? '' : '/' . (int) $item['id']),
            'item' => $item,
            'fields' => $fields,
            'old' => $old['values'] ?? [],
            'selectedVolunteerIds' => $selectedVolunteerIds,
            'user' => SessionSecurity::user(),
            'page' => $resource,
            'title' => ($id === null ? 'Ajouter ' : 'Modifier ') . $this->resourceLabel($resource),
            'csrf' => SessionSecurity::csrfToken(),
            'flash' => is_string($flash) ? $flash : null,
        ]);
    }

    public function create(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        return $this->save($request, $response, $args, null);
    }

    public function update(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        return $this->save($request, $response, $args, (int) ($args['id'] ?? 0));
    }

    public function delete(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        $denied = $this->authorize($response);
        if ($denied !== null) {
            return $denied;
        }
        if (!SessionSecurity::verifyCsrf($this->parsedBody($request)['csrf'] ?? null)) {
            $response->getBody()->write('Jeton CSRF invalide. Rechargez la page puis réessayez.');
            return $response->withStatus(403);
        }

        $resource = (string) ($args['resource'] ?? '');
        $id = (int) ($args['id'] ?? 0);
        $user = SessionSecurity::user();

        try {
            $this->service->delete($resource, $id, (int) $user['id']);
            $this->flash('Élément supprimé.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            $this->flash($exception->getMessage());
        }

        return $this->redirect($response, $this->resourcePath($resource));
    }

    private function save(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args,
        ?int $id
    ): ResponseInterface {
        $denied = $this->authorize($response);
        if ($denied !== null) {
            return $denied;
        }
        $input = $this->parsedBody($request);
        if (!SessionSecurity::verifyCsrf($input['csrf'] ?? null)) {
            $response->getBody()->write('Jeton CSRF invalide. Rechargez la page puis réessayez.');
            return $response->withStatus(403);
        }

        $resource = (string) ($args['resource'] ?? '');
        $user = SessionSecurity::user();
        try {
            $this->service->save($resource, $id, $input, (int) $user['id']);
            $this->flash($id === null ? 'Élément ajouté.' : 'Modifications enregistrées.');
            return $this->redirect($response, $this->resourcePath($resource));
        } catch (InvalidArgumentException $exception) {
            $safeInput = $input;
            unset($safeInput['csrf'], $safeInput['password']);
            foreach ($safeInput as $key => $value) {
                if (!is_scalar($value) && !($key === 'volunteer_ids' && is_array($value))) {
                    unset($safeInput[$key]);
                }
            }
            if (isset($safeInput['volunteer_ids']) && is_array($safeInput['volunteer_ids'])) {
                $safeInput['volunteer_ids'] = array_values(array_filter(
                    $safeInput['volunteer_ids'],
                    static fn (mixed $value): bool => is_scalar($value)
                ));
            }
            if ($resource === 'volunteers') {
                $safeInput['is_active'] = isset($input['is_active']) && is_scalar($input['is_active'])
                    ? $input['is_active']
                    : '';
            }
            SessionSecurity::start();
            $_SESSION['management_form_old'] = [
                'resource' => $resource,
                'id' => $id,
                'values' => $safeInput,
            ];
            $this->flash($exception->getMessage());
            return $this->redirect($response, $this->formPath($resource, $id));
        }
    }

    private function authorize(ResponseInterface $response): ?ResponseInterface
    {
        SessionSecurity::start();
        if (SessionSecurity::user() === null) {
            return $response->withHeader('Location', '/login')->withStatus(303);
        }
        if (!SessionSecurity::hasRole(['ADMIN', 'MANAGER'])) {
            $response->getBody()->write('Accès réservé aux administrateurs et responsables.');
            return $response->withStatus(403);
        }

        return null;
    }

    private function parsedBody(ServerRequestInterface $request): array
    {
        $body = $request->getParsedBody();
        return is_array($body) ? $body : [];
    }

    private function flash(string $message): void
    {
        SessionSecurity::start();
        $_SESSION['management_flash'] = $message;
    }

    private function redirect(ResponseInterface $response, string $path): ResponseInterface
    {
        return $response->withHeader('Location', $path)->withStatus(303);
    }

    private function formPath(string $resource, ?int $id): string
    {
        return '/manage/' . rawurlencode($resource) . '/'
            . ($id === null ? 'new' : $id . '/edit');
    }

    private function resourcePath(string $resource): string
    {
        return '/' . rawurlencode($resource);
    }

    private function resourceLabel(string $resource): string
    {
        return match ($resource) {
            'events' => 'un événement',
            'activities' => 'une activité',
            'volunteers' => 'un bénévole',
            'equipment' => 'du matériel',
            'incidents' => 'un incident',
            default => throw new InvalidArgumentException('Type de page inconnu.'),
        };
    }
}
