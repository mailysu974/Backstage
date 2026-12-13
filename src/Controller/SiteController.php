<?php

declare(strict_types=1);

namespace App\Controller;

use DateTimeImmutable;
use App\Http\SessionSecurity;
use App\Http\ViewRenderer;
use App\Service\ManagementService;
use App\Service\PlanningService;
use App\Service\ProgramService;
use Medoo\Medoo;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class SiteController
{
    private const SORT_OPTIONS = [
        'date_asc' => 'Date croissante',
        'date_desc' => 'Date décroissante',
        'title' => 'Nom',
    ];

    public function __construct(
        private Medoo $database,
        private ViewRenderer $renderer,
        private PlanningService $planningService,
        private ManagementService $managementService,
        private ProgramService $programService
    ) {
    }

    public function accueil(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        SessionSecurity::start();
        $user = SessionSecurity::user();
        if ($user === null) {
            return $response->withHeader('Location', '/login')->withStatus(303);
        }

        $activities = $this->database->select(
            'activities',
            '*',
            ['ORDER' => ['starts_at' => 'ASC']]
        );
        foreach ($activities as &$activity) {
            $assigned = $this->database->count('assignments', [
                'activity_id' => $activity['id'],
                'status' => 'ASSIGNED',
            ]);
            $activity = $this->planningService->withPreparationState($activity, $assigned);
        }
        unset($activity);
        $assignmentCount = $this->database->query(
            'SELECT COUNT(DISTINCT ass.user_id) AS total
             FROM assignments ass
             INNER JOIN users u ON u.id = ass.user_id
             WHERE ass.status = \'ASSIGNED\' AND u.is_active = 1'
        );
        $assignedVolunteerCount = $assignmentCount === null
            ? 0
            : (int) $assignmentCount->fetchColumn();

        return $this->renderer->render($response, 'site', [
            'page' => 'accueil',
            'title' => 'Actions solidaires',
            'user' => $user,
            'activities' => $activities,
            'activeVolunteerCount' => (int) $this->database->count('users', [
                'role' => 'VOLUNTEER',
                'is_active' => true,
            ]),
            'assignedVolunteerCount' => $assignedVolunteerCount,
            'lateReturnCount' => (int) $this->database->count('equipment_allocations', [
                'status' => 'APPROVED',
                'expected_return_at[<]' => date('Y-m-d H:i:s'),
                'actual_return_at' => null,
            ]),
            'csrf' => SessionSecurity::csrfToken(),
            'canManage' => SessionSecurity::hasRole(['ADMIN', 'MANAGER']),
            'flash' => $this->takeFlash(),
        ]);
    }

    public function events(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $allEvents = $this->managementService->all('events');
        $statusOptions = $this->managementService->statusOptions('events');
        $filters = $this->listFilters($request, $statusOptions, false);
        $eventActivityCounts = [];
        foreach ($allEvents as $event) {
            $eventActivityCounts[(int) $event['id']] = (int) $this->database->count(
                'activities',
                ['event_id' => (int) $event['id']]
            );
        }

        return $this->requirePage($response, 'events', 'Événements', [
            'events' => $this->filterRows($allEvents, $filters, ['title', 'description']),
            'filters' => $filters,
            'filterError' => $filters['error'],
            'filtersActive' => $this->filtersActive($filters),
            'statusOptions' => $statusOptions,
            'sortOptions' => self::SORT_OPTIONS,
            'eventActivityCounts' => $eventActivityCounts,
        ]);
    }

    public function activities(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $eventOptions = $this->managementService->options('events');
        $statusOptions = $this->managementService->statusOptions('activities');
        $filters = $this->listFilters($request, $statusOptions, true);
        $activities = $this->database->select('activities', '*', ['ORDER' => ['starts_at' => 'ASC']]);
        foreach ($activities as &$activity) {
            $assigned = $this->database->count('assignments', [
                'activity_id' => $activity['id'],
                'status' => 'ASSIGNED',
            ]);
            $activity = $this->planningService->withPreparationState($activity, $assigned);
        }
        unset($activity);

        return $this->requirePage($response, 'activities', 'Activités', [
            'activities' => $this->filterRows($activities, $filters, ['title', 'location', 'description']),
            'eventOptions' => $eventOptions,
            'filters' => $filters,
            'filterError' => $filters['error'],
            'filtersActive' => $this->filtersActive($filters),
            'statusOptions' => $statusOptions,
            'sortOptions' => self::SORT_OPTIONS,
        ]);
    }

    public function volunteers(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $volunteers = $this->database->select(
            'users',
            ['id', 'first_name', 'last_name', 'email', 'role', 'is_active'],
            ['role' => 'VOLUNTEER', 'ORDER' => ['last_name' => 'ASC']]
        );

        return $this->requirePage($response, 'volunteers', 'Bénévoles', [
            'volunteers' => $volunteers,
        ]);
    }

    public function equipment(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        return $this->requirePage($response, 'equipment', 'Matériel', [
            'equipment' => $this->database->select('equipment', '*', ['ORDER' => ['name' => 'ASC']]),
        ]);
    }

    public function incidents(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $incidents = $this->database->select(
            'incidents',
            ['id', 'activity_id', 'title', 'description', 'status', 'created_at'],
            ['ORDER' => ['created_at' => 'DESC']]
        );

        return $this->requirePage($response, 'incidents', 'Incidents', [
            'incidents' => $incidents,
        ]);
    }

    public function activity(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        $activity = $this->database->get('activities', '*', ['id' => (int) ($args['id'] ?? 0)]);
        if (!is_array($activity)) {
            return $response->withStatus(404);
        }

        $assigned = $this->database->select(
            'assignments',
            ['id', 'user_id', 'status'],
            ['activity_id' => (int) $activity['id'], 'status' => 'ASSIGNED']
        );
        $activity = $this->planningService->withPreparationState($activity, count($assigned));
        $assignedUsers = [];
        foreach ($assigned as $assignment) {
            $user = $this->database->get(
                'users',
                ['id', 'first_name', 'last_name'],
                ['id' => (int) $assignment['user_id']]
            );
            if (is_array($user)) {
                $user['assignment_id'] = (int) $assignment['id'];
                $assignedUsers[] = $user;
            }
        }

        $allocations = $this->database->select(
            'equipment_allocations',
            ['id', 'equipment_id', 'quantity_requested', 'status'],
            [
                'activity_id' => (int) $activity['id'],
                'status[!]' => 'CANCELLED',
            ]
        );
        foreach ($allocations as &$allocation) {
            $allocation['equipment'] = $this->database->get(
                'equipment',
                ['name', 'quantity'],
                ['id' => (int) $allocation['equipment_id']]
            );
        }
        unset($allocation);

        $incidents = $this->database->select(
            'incidents',
            ['id', 'title', 'description', 'status'],
            ['activity_id' => (int) $activity['id']]
        );

        return $this->requirePage($response, 'activity', $activity['title'], [
            'activity' => $activity,
            'assignedUsers' => $assignedUsers,
            'availableVolunteers' => $this->database->select(
                'users',
                ['id', 'first_name', 'last_name'],
                ['role' => 'VOLUNTEER', 'is_active' => true, 'ORDER' => ['last_name' => 'ASC']]
            ),
            'availableEquipment' => $this->database->select(
                'equipment',
                ['id', 'name', 'quantity'],
                ['status' => 'AVAILABLE', 'ORDER' => ['name' => 'ASC']]
            ),
            'allocations' => $allocations,
            'incidents' => $incidents,
        ]);
    }

    public function publicActivity(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args
    ): ResponseInterface {
        $activity = $this->programService->publishedActivity((int) ($args['id'] ?? 0));
        if ($activity === null) {
            return $response->withStatus(404);
        }

        return $this->renderer->render($response, 'public-activity', [
            'activity' => $activity,
            'page' => 'public-program',
            'user' => null,
            'csrf' => '',
        ]);
    }

    private function requirePage(
        ResponseInterface $response,
        string $page,
        string $title,
        array $data
    ): ResponseInterface {
        SessionSecurity::start();
        $user = SessionSecurity::user();
        if ($user === null) {
            return $response->withHeader('Location', '/login')->withStatus(303);
        }

        return $this->renderer->render($response, 'site', array_merge([
            'page' => $page,
            'title' => $title,
            'user' => $user,
            'csrf' => SessionSecurity::csrfToken(),
            'canManage' => SessionSecurity::hasRole(['ADMIN', 'MANAGER']),
            'flash' => $this->takeFlash(),
        ], $data));
    }

    private function takeFlash(): ?string
    {
        SessionSecurity::start();
        $flash = $_SESSION['management_flash'] ?? null;
        unset($_SESSION['management_flash']);

        return is_string($flash) ? $flash : null;
    }

    private function listFilters(
        ServerRequestInterface $request,
        array $statusOptions,
        bool $includeEvent
    ): array {
        $query = $request->getQueryParams();
        $error = null;
        $search = $query['q'] ?? '';
        if (!is_string($search)) {
            $search = '';
            $error = 'Le texte recherché est invalide.';
        }
        $search = trim($search);

        $status = $query['status'] ?? '';
        if (!is_string($status) || ($status !== '' && !array_key_exists($status, $statusOptions))) {
            $status = '';
            $error = $error ?? 'Le filtre d’état est invalide.';
        }

        $from = $this->filterDate($query['from'] ?? '', 'début', $error);
        $to = $this->filterDate($query['to'] ?? '', 'fin', $error);
        if ($from !== null && $to !== null && $from > $to) {
            $from = null;
            $to = null;
            $error = $error ?? 'La date de début du filtre doit précéder sa date de fin.';
        }

        $eventId = null;
        if ($includeEvent && isset($query['event_id']) && $query['event_id'] !== '') {
            $validatedEventId = is_scalar($query['event_id'])
                ? filter_var($query['event_id'], FILTER_VALIDATE_INT)
                : false;
            if ($validatedEventId === false || $validatedEventId < 1) {
                $error = $error ?? 'Le filtre d’événement est invalide.';
            } else {
                $eventId = (int) $validatedEventId;
            }
        }

        $sort = $query['sort'] ?? 'date_asc';
        if (!is_string($sort) || !array_key_exists($sort, self::SORT_OPTIONS)) {
            $sort = 'date_asc';
            $error = $error ?? 'Le tri demandé est invalide.';
        }

        return [
            'q' => $search,
            'status' => $status,
            'from' => $from,
            'to' => $to,
            'event_id' => $eventId,
            'sort' => $sort,
            'error' => $error,
        ];
    }

    private function filterDate(mixed $value, string $label, ?string &$error): ?string
    {
        if ($value === '') {
            return null;
        }
        if (!is_string($value)) {
            $error = $error ?? 'La date de ' . $label . ' du filtre est invalide.';
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($dateErrors !== false
                && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value) {
            $error = $error ?? 'La date de ' . $label . ' du filtre est invalide.';
            return null;
        }

        return $value;
    }

    private function filterRows(array $rows, array $filters, array $searchFields): array
    {
        $filtered = array_filter($rows, static function (array $row) use (
            $filters,
            $searchFields
        ): bool {
            if ($filters['status'] !== '' && ($row['status'] ?? null) !== $filters['status']) {
                return false;
            }
            if ($filters['event_id'] !== null
                && (int) ($row['event_id'] ?? 0) !== $filters['event_id']) {
                return false;
            }

            $startDate = substr((string) ($row['starts_at'] ?? ''), 0, 10);
            if ($filters['from'] !== null && $startDate < $filters['from']) {
                return false;
            }
            if ($filters['to'] !== null && $startDate > $filters['to']) {
                return false;
            }

            if ($filters['q'] !== '') {
                $matches = false;
                foreach ($searchFields as $field) {
                    $value = (string) ($row[$field] ?? '');
                    $position = function_exists('mb_stripos')
                        ? mb_stripos($value, $filters['q'], 0, 'UTF-8')
                        : stripos($value, $filters['q']);
                    if ($position !== false) {
                        $matches = true;
                        break;
                    }
                }
                if (!$matches) {
                    return false;
                }
            }

            return true;
        });

        usort($filtered, static function (array $left, array $right) use ($filters): int {
            if ($filters['sort'] === 'title') {
                return strnatcasecmp((string) ($left['title'] ?? ''), (string) ($right['title'] ?? ''));
            }
            $comparison = strcmp(
                (string) ($left['starts_at'] ?? ''),
                (string) ($right['starts_at'] ?? '')
            );
            return $filters['sort'] === 'date_desc' ? -$comparison : $comparison;
        });

        return array_values($filtered);
    }

    private function filtersActive(array $filters): bool
    {
        return $filters['q'] !== ''
            || $filters['status'] !== ''
            || $filters['from'] !== null
            || $filters['to'] !== null
            || $filters['event_id'] !== null;
    }
}
