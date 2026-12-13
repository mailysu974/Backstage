<?php

declare(strict_types=1);

use App\Database\DatabaseFactory;
use App\Controller\AuthController;
use App\Controller\EquipmentController;
use App\Controller\ManagementController;
use App\Controller\PlanningController;
use App\Controller\SiteController;
use App\Http\SessionSecurity;
use App\Http\ViewRenderer;
use App\Repository\AuthRepository;
use App\Repository\EquipmentRepository;
use App\Repository\ManagementRepository;
use App\Repository\PlanningRepository;
use App\Repository\ProgramRepository;
use App\Service\AuthService;
use App\Service\EquipmentService;
use App\Service\ManagementService;
use App\Service\PlanningService;
use App\Service\ProgramService;
use Dotenv\Dotenv;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;
use Slim\Factory\AppFactory;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
Dotenv::createImmutable($root)->safeLoad();
$settings = require $root . '/config/settings.php';
$database = DatabaseFactory::create($settings['database']);
$planning = new PlanningService(new PlanningRepository($database));

$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$testOutput = [];

$auth = new AuthService(new AuthRepository($database));
$demoUser = $auth->authenticate('camille.durand@example.test', 'password');
$check(is_array($demoUser), 'Le compte administrateur de démonstration doit pouvoir se connecter.');
$check((string) $demoUser['role'] === 'ADMIN', 'Le compte de démonstration doit avoir le rôle ADMIN.');

$programService = new ProgramService(new ProgramRepository($database));
$renderer = new ViewRenderer($root . '/templates');
$equipmentService = new EquipmentService(new EquipmentRepository($database));
$equipmentController = new EquipmentController(
    $equipmentService,
    $programService,
    $renderer
);
$management = new ManagementService(
    new ManagementRepository($database),
    $equipmentService,
    $planning
);
$managementController = new ManagementController($management, $renderer);
$authController = new AuthController($auth, $renderer);
$planningController = new PlanningController($planning, $programService, $renderer);
$webApp = AppFactory::create();
$webApp->addRoutingMiddleware();
(require $root . '/routes/web.php')(
    $webApp,
    $equipmentController,
    $authController,
    $planningController,
    new SiteController($database, $renderer, $planning, $management, $programService),
    $managementController
);
$requestFactory = new ServerRequestFactory();
$responseFactory = new ResponseFactory();
$streamFactory = new StreamFactory();
$jsonRequest = static function (string $path, array $headers = []) use (
    $requestFactory,
    $streamFactory
): \Psr\Http\Message\ServerRequestInterface {
    $request = $requestFactory
        ->createServerRequest('POST', $path)
        ->withHeader('Content-Type', 'application/json')
        ->withBody($streamFactory->createStream('{}'));
    foreach ($headers as $name => $value) {
        $request = $request->withHeader($name, $value);
    }

    return $request;
};
$response = static function () use ($responseFactory): \Psr\Http\Message\ResponseInterface {
    return $responseFactory->createResponse();
};

SessionSecurity::start();
$_SESSION = [];
$publicEventId = null;
$publishedActivityId = null;
$unpublishedActivityId = null;
try {
    $database->insert('events', [
        'title' => 'TEST événement programme public',
        'description' => 'Données fictives de recette.',
        'starts_at' => '2027-01-20 08:00:00',
        'ends_at' => '2027-01-20 20:00:00',
        'status' => 'PUBLISHED',
    ]);
    $publicEventId = (int) $database->id();
    $database->insert('activities', [
        'event_id' => $publicEventId,
        'title' => 'TEST activité programme public',
        'description' => 'Détail public de recette.',
        'location' => 'Salle de test',
        'starts_at' => '2027-01-20 10:00:00',
        'ends_at' => '2027-01-20 11:00:00',
        'status' => 'PUBLISHED',
        'min_volunteers' => 1,
    ]);
    $publishedActivityId = (int) $database->id();
    $database->insert('activities', [
        'event_id' => $publicEventId,
        'title' => 'TEST activité non publiée',
        'location' => 'Lieu privé',
        'starts_at' => '2027-01-20 12:00:00',
        'ends_at' => '2027-01-20 13:00:00',
        'status' => 'PLANNED',
        'min_volunteers' => 1,
    ]);
    $unpublishedActivityId = (int) $database->id();

    $publicHomeResponse = $webApp->handle(
        $requestFactory->createServerRequest('GET', 'http://localhost/')
    );
    $check(
        $publicHomeResponse->getStatusCode() === 200
            && str_contains((string) $publicHomeResponse->getBody(), 'TEST activité programme public'),
        'La vitrine publique doit être accessible sans session et afficher le programme publié.'
    );

    $publicActivityResponse = $webApp->handle(
        $requestFactory->createServerRequest(
            'GET',
            'http://localhost/programme/' . $publishedActivityId
        )
    );
    $publicActivityHtml = (string) $publicActivityResponse->getBody();
    $check(
        $publicActivityResponse->getStatusCode() === 200
            && str_contains($publicActivityHtml, 'TEST activité programme public')
            && !str_contains($publicActivityHtml, 'Équipe bénévole')
            && !str_contains($publicActivityHtml, 'Matériel affecté'),
        'La fiche publique doit montrer une activité publiée sans données de gestion internes.'
    );

    $unpublishedPublicResponse = $webApp->handle(
        $requestFactory->createServerRequest(
            'GET',
            'http://localhost/programme/' . $unpublishedActivityId
        )
    );
    $check(
        $unpublishedPublicResponse->getStatusCode() === 404,
        'Une activité non publiée ne doit pas être consultable dans la vitrine publique.'
    );
} finally {
    if ($publishedActivityId !== null) {
        $database->delete('activities', ['id' => $publishedActivityId]);
    }
    if ($unpublishedActivityId !== null) {
        $database->delete('activities', ['id' => $unpublishedActivityId]);
    }
    if ($publicEventId !== null) {
        $database->delete('events', ['id' => $publicEventId]);
    }
}
$testOutput[] = 'Vitrine publique : GET / 200 sans session ; fiche publiée 200 ; fiche non publiée 404.';
$check(
    $authController->apiCsrf(
        $requestFactory->createServerRequest('GET', '/api/csrf'),
        $response()
    )->getStatusCode() === 403,
    'API-CSRF doit refuser une session anonyme.'
);
$check(
    $planningController->apiAssign($jsonRequest('/api/assignments'), $response())->getStatusCode() === 403,
    'Une affectation API doit refuser une session anonyme.'
);
$check(
    $equipmentController->apiCreate($jsonRequest('/api/equipment'), $response())->getStatusCode() === 403,
    'La création API de matériel doit refuser une session anonyme.'
);
$webRequest = $requestFactory->createServerRequest('POST', '/equipment')
    ->withParsedBody([]);
$check(
    $equipmentController->webCreate($webRequest, $response())->getStatusCode() === 403,
    'La création HTML de matériel doit refuser une session anonyme.'
);
$check(
    $managementController->create(
        $requestFactory->createServerRequest('POST', '/manage/events')->withParsedBody([]),
        $response(),
        ['resource' => 'events']
    )->getStatusCode() === 303,
    'Un formulaire de gestion anonyme doit rediriger vers la connexion.'
);

SessionSecurity::start();
$_SESSION = [
    'user' => ['id' => 2, 'role' => 'MANAGER'],
    'csrf' => 'known-test-token',
];
$csrfResponse = $authController->apiCsrf(
    $requestFactory->createServerRequest('GET', '/api/csrf'),
    $response()
);
$csrfPayload = json_decode((string) $csrfResponse->getBody(), true, 512, JSON_THROW_ON_ERROR);
$check(
    $csrfResponse->getStatusCode() === 200
        && ($csrfPayload['csrf'] ?? null) === 'known-test-token',
    'Un responsable connecté doit pouvoir récupérer le jeton CSRF de sa session.'
);
$protectedWrites = [
    $planningController->apiAssign($jsonRequest('/api/assignments'), $response()),
    $planningController->apiUnassign(
        $jsonRequest('/api/assignments/0/cancel'),
        $response(),
        ['id' => '0']
    ),
    $planningController->apiAllocate($jsonRequest('/api/equipment-allocations'), $response()),
    $planningController->apiCancelAllocation(
        $jsonRequest('/api/equipment-allocations/0/cancel'),
        $response(),
        ['id' => '0']
    ),
    $planningController->apiMarkReady(
        $jsonRequest('/api/activities/0/ready'),
        $response(),
        ['id' => '0']
    ),
    $equipmentController->apiCreate($jsonRequest('/api/equipment'), $response()),
];
foreach ($protectedWrites as $protectedWrite) {
    $check(
        $protectedWrite->getStatusCode() === 403,
        'Chaque écriture API doit refuser un jeton CSRF manquant.'
    );
}
$validCsrfHeader = ['X-CSRF-Token' => 'known-test-token'];
$check(
    $planningController->apiAssign(
        $jsonRequest('/api/assignments', $validCsrfHeader),
        $response()
    )->getStatusCode() === 422,
    'Une écriture authentifiée avec CSRF valide doit atteindre la validation métier.'
);
$check(
    $planningController->apiUnassign(
        $jsonRequest('/api/assignments/0/cancel', $validCsrfHeader),
        $response(),
        ['id' => '0']
    )->getStatusCode() === 404,
    'La désaffectation avec CSRF valide doit atteindre la recherche d’affectation.'
);
$_SESSION['user']['role'] = 'VOLUNTEER';
$check(
    $planningController->apiAssign(
        $jsonRequest('/api/assignments', $validCsrfHeader),
        $response()
    )->getStatusCode() === 403,
    'Un bénévole ne peut pas effectuer une écriture réservée aux responsables.'
);
$_SESSION['user']['role'] = 'MANAGER';
$eventsPage = $webApp->handle(
    $requestFactory->createServerRequest('GET', 'http://localhost/events')
);
$activitiesPage = $webApp->handle(
    $requestFactory->createServerRequest('GET', 'http://localhost/activities')
);
$eventFormPage = $webApp->handle(
    $requestFactory->createServerRequest('GET', 'http://localhost/manage/events/new')
);
$activityFormPage = $webApp->handle(
    $requestFactory->createServerRequest('GET', 'http://localhost/manage/activities/new')
);
$check(
    $eventsPage->getStatusCode() === 200
        && str_contains((string) $eventsPage->getBody(), 'href="/manage/events/new"')
        && str_contains((string) $eventsPage->getBody(), 'href="/activities"'),
    'Un responsable doit pouvoir accéder à la liste et au formulaire de création des événements.'
);
$check(
    $activitiesPage->getStatusCode() === 200
        && str_contains((string) $activitiesPage->getBody(), 'href="/manage/activities/new"')
        && str_contains((string) $activitiesPage->getBody(), 'href="/events"')
        && str_contains((string) $activitiesPage->getBody(), 'La suppression effacera aussi les affectations'),
    'Un responsable doit pouvoir accéder à la liste et au formulaire de création des activités.'
);
$check(
    $eventFormPage->getStatusCode() === 200
        && str_contains((string) $eventFormPage->getBody(), 'action="/manage/events"')
        && str_contains((string) $eventFormPage->getBody(), 'name="starts_at"')
        && str_contains((string) $eventFormPage->getBody(), 'Renseignez la date et l’heure')
    && str_contains((string) $eventFormPage->getBody(), 'value="DRAFT"')
    && str_contains((string) $eventFormPage->getBody(), 'Brouillon')
    && str_contains((string) $eventFormPage->getBody(), 'data-past-date-warning')
        && $activityFormPage->getStatusCode() === 200
        && str_contains((string) $activityFormPage->getBody(), 'action="/manage/activities"')
        && str_contains((string) $activityFormPage->getBody(), 'name="event_id"')
    && str_contains((string) $activityFormPage->getBody(), 'min="1"')
    && str_contains((string) $activityFormPage->getBody(), 'value="CANCELLED"')
    && str_contains((string) $activityFormPage->getBody(), 'Annulée')
        && str_contains((string) $activityFormPage->getBody(), 'Gérer les événements'),
    'Les formulaires de création d’événement et d’activité doivent être accessibles aux responsables.'
);
$check(
    $managementController->create(
        $requestFactory->createServerRequest('POST', '/manage/events')->withParsedBody([]),
        $response(),
        ['resource' => 'events']
    )->getStatusCode() === 403,
    'Un formulaire de gestion sans jeton CSRF doit être refusé.'
);
$_SESSION = [];
session_destroy();

$database->insert('events', [
    'title' => 'TEST règles métier',
    'description' => 'Événement temporaire réservé aux tests.',
    'starts_at' => '2027-01-01 08:00:00',
    'ends_at' => '2027-01-01 20:00:00',
    'status' => 'DRAFT',
]);
$rulesEventId = (int) $database->id();

$database->insert('activities', [
    'event_id' => $rulesEventId,
    'title' => 'TEST B1 A',
    'location' => 'Test',
    'starts_at' => '2026-12-20 10:00:00',
    'ends_at' => '2026-12-20 11:00:00',
    'status' => 'PLANNED',
    'min_volunteers' => 1,
]);
$activityA = (int) $database->id();
$database->insert('activities', [
    'event_id' => $rulesEventId,
    'title' => 'TEST B1 Jointif',
    'location' => 'Test',
    'starts_at' => '2026-12-20 11:00:00',
    'ends_at' => '2026-12-20 12:00:00',
    'status' => 'PLANNED',
    'min_volunteers' => 1,
]);
$activityJoint = (int) $database->id();
$database->insert('activities', [
    'event_id' => $rulesEventId,
    'title' => 'TEST B1 Conflit',
    'location' => 'Test',
    'starts_at' => '2026-12-20 10:30:00',
    'ends_at' => '2026-12-20 11:30:00',
    'status' => 'PLANNED',
    'min_volunteers' => 1,
]);
$activityConflict = (int) $database->id();

try {
    $planning->assign((int) $activityA, 3);
    $planning->assign((int) $activityJoint, 3);

    $conflictRefused = false;
    try {
        $planning->assign((int) $activityConflict, 3);
    } catch (InvalidArgumentException $exception) {
        $conflictRefused = str_contains($exception->getMessage(), 'B1');
    }
    $check($conflictRefused, 'B1 doit refuser un chevauchement.');
} finally {
    $database->delete('assignments', ['activity_id' => [(int) $activityA, (int) $activityJoint, (int) $activityConflict]]);
    $database->delete('activities', [
        'id' => [(int) $activityA, (int) $activityJoint, (int) $activityConflict],
    ]);
}

$database->insert('equipment', [
    'name' => 'TEST B3 Micro',
    'quantity' => 1,
    'status' => 'AVAILABLE',
]);
$equipment = (int) $database->id();
$database->insert('activities', [
    'event_id' => $rulesEventId,
    'title' => 'TEST B3 A',
    'location' => 'Test',
    'starts_at' => '2026-12-21 10:00:00',
    'ends_at' => '2026-12-21 12:00:00',
    'status' => 'PLANNED',
    'min_volunteers' => 1,
]);
$allocationA = (int) $database->id();
$database->insert('activities', [
    'event_id' => $rulesEventId,
    'title' => 'TEST B3 B',
    'location' => 'Test',
    'starts_at' => '2026-12-21 11:00:00',
    'ends_at' => '2026-12-21 13:00:00',
    'status' => 'PLANNED',
    'min_volunteers' => 1,
]);
$allocationB = (int) $database->id();

$firstAllocationId = null;
try {
    $first = $planning->allocate((int) $allocationA, (int) $equipment, 1);
    $firstAllocationId = (int) $first['id'];

    $stockRefused = false;
    try {
        $planning->allocate((int) $allocationB, (int) $equipment, 1);
    } catch (InvalidArgumentException $exception) {
        $stockRefused = str_contains($exception->getMessage(), 'B3');
    }
    $check($stockRefused, 'B3 doit refuser le stock épuisé sur un chevauchement.');

    $planning->cancelAllocation($firstAllocationId);
    $second = $planning->allocate((int) $allocationB, (int) $equipment, 1);
    $check(is_array($second) && (int) $second['quantity_requested'] === 1, 'B3 doit libérer la capacité après annulation.');
} finally {
    $database->delete('equipment_allocations', ['activity_id' => [(int) $allocationA, (int) $allocationB]]);
    $database->delete('equipment', ['id' => (int) $equipment]);
    $database->delete('activities', ['id' => [(int) $allocationA, (int) $allocationB]]);
}

$database->insert('activities', [
    'event_id' => $rulesEventId,
    'title' => 'TEST B5',
    'location' => 'Test',
    'starts_at' => '2026-12-22 10:00:00',
    'ends_at' => '2026-12-22 12:00:00',
    'status' => 'PLANNED',
    'min_volunteers' => 2,
]);
$readyActivity = (int) $database->id();

try {
    $thresholdRefused = false;
    try {
        $planning->markReady((int) $readyActivity);
    } catch (InvalidArgumentException $exception) {
        $thresholdRefused = str_contains($exception->getMessage(), 'B5');
    }
    $check($thresholdRefused, 'B5 doit refuser une activité sous son seuil.');

    $planning->assign((int) $readyActivity, 3);
    $planning->assign((int) $readyActivity, 4);
    $ready = $planning->markReady((int) $readyActivity);
    $check((string) $ready['status'] === 'READY', 'B5 doit accepter une activité au seuil.');
} finally {
    $database->delete('assignments', ['activity_id' => (int) $readyActivity]);
    $database->delete('activities', ['id' => (int) $readyActivity]);
}

$database->insert('activities', [
    'event_id' => $rulesEventId,
    'title' => 'TEST B5 retrait sous seuil',
    'location' => 'Test',
    'starts_at' => '2027-01-15 10:00:00',
    'ends_at' => '2027-01-15 12:00:00',
    'status' => 'PLANNED',
    'min_volunteers' => 3,
]);
$reviewActivity = (int) $database->id();
$database->insert('activities', [
    'event_id' => $rulesEventId,
    'title' => 'TEST B5 retrait au-dessus du seuil',
    'location' => 'Test',
    'starts_at' => '2027-01-16 10:00:00',
    'ends_at' => '2027-01-16 12:00:00',
    'status' => 'PLANNED',
    'min_volunteers' => 3,
]);
$stillReadyActivity = (int) $database->id();

try {
    foreach ([3, 4, 5] as $userId) {
        $planning->assign((int) $reviewActivity, $userId);
    }
    $planning->markReady((int) $reviewActivity);
    $beforeReview = null;
    foreach ($planning->dashboard() as $row) {
        if ((int) $row['id'] === (int) $reviewActivity) {
            $beforeReview = $row;
            break;
        }
    }
    $check(
        is_array($beforeReview)
            && $beforeReview['preparation_status'] === 'READY'
            && (int) $beforeReview['assigned'] === 3
            && (int) $beforeReview['preparation_score'] === 100
            && $beforeReview['preparation_color'] === 'GREEN',
        'Preuve avant : 3/3 affectés, préparation READY et feu vert.'
    );

    $assignmentToCancel = $database->get('assignments', 'id', [
        'activity_id' => (int) $reviewActivity,
        'user_id' => 3,
        'status' => 'ASSIGNED',
    ]);
    SessionSecurity::start();
    $_SESSION = [
        'user' => ['id' => 2, 'role' => 'MANAGER'],
        'csrf' => 'known-test-token',
    ];
    $cancelResponse = $planningController->apiUnassign(
        $jsonRequest('/api/assignments/' . $assignmentToCancel . '/cancel', $validCsrfHeader),
        $response(),
        ['id' => (string) $assignmentToCancel]
    );
    $check(
        $cancelResponse->getStatusCode() === 200,
        'La désaffectation autorisée doit répondre HTTP 200 ; obtenu '
            . $cancelResponse->getStatusCode() . ' : ' . (string) $cancelResponse->getBody()
    );
    $cancelPayload = json_decode((string) $cancelResponse->getBody(), true, 512, JSON_THROW_ON_ERROR);
    $reviewedActivity = $cancelPayload['activity'] ?? [];
    $check(
        (string) $reviewedActivity['status'] === 'READY'
            && (string) $reviewedActivity['preparation_status'] === 'TO_REVIEW'
            && (string) $reviewedActivity['preparation_label'] === 'À REVOIR'
            && (int) $reviewedActivity['assigned'] === 2
            && (int) $reviewedActivity['preparation_score'] === 50
            && $reviewedActivity['preparation_color'] === 'AMBER',
        'Preuve après : 2/3 affectés, préparation TO_REVIEW et feu orange.'
    );
    $dashboardAfterRemoval = null;
    foreach ($planning->dashboard() as $row) {
        if ((int) $row['id'] === (int) $reviewActivity) {
            $dashboardAfterRemoval = $row;
            break;
        }
    }
    $check(
        is_array($dashboardAfterRemoval)
            && $dashboardAfterRemoval['preparation_status'] === 'TO_REVIEW'
            && (int) $dashboardAfterRemoval['assigned'] === 2,
        'Après relecture du dashboard, l’activité reste À REVOIR à 2/3.'
    );

    foreach ([3, 4, 5, 6] as $userId) {
        $planning->assign((int) $stillReadyActivity, $userId);
    }
    $planning->markReady((int) $stillReadyActivity);
    $assignmentToCancel = $database->get('assignments', 'id', [
        'activity_id' => (int) $stillReadyActivity,
        'user_id' => 3,
        'status' => 'ASSIGNED',
    ]);
    $afterSufficientRemoval = $planning->unassign((int) $assignmentToCancel);
    $stillReady = $afterSufficientRemoval['activity'];
    $check(
        (string) $stillReady['status'] === 'READY'
            && (string) $stillReady['preparation_status'] === 'READY'
            && (int) $stillReady['assigned'] === 3,
        'Avec 3/3 bénévoles restants après désaffectation, l’activité reste prête.'
    );
    $_SESSION = [];
    session_destroy();
    $testOutput[] = 'Preuve B5 : 3/3 READY -> 2/3 À REVOIR ; 4/3 READY -> 3/3 READY.';
} finally {
    $database->delete('assignments', [
        'activity_id' => [(int) $reviewActivity, (int) $stillReadyActivity],
    ]);
    $database->delete('activities', [
        'id' => [(int) $reviewActivity, (int) $stillReadyActivity],
    ]);
}
$check(
    $database->get('events', 'status', ['id' => 1]) === 'PUBLISHED'
        && (int) $database->count('v_public_program') >= 1,
    'Les tests de règles métier doivent laisser visible le programme publié de démonstration.'
);
$database->delete('events', ['id' => $rulesEventId]);

$crudEventId = null;
$deletableEventId = null;
$crudVolunteerId = null;
$crudActivityIds = [];
$crudEquipmentId = null;
$webEquipmentId = null;
$webAllocationId = null;
$deletableEquipmentId = null;
$deletableActivityId = null;
$crudAllocationIds = [];
$crudIncidentId = null;
try {
    $crudEventId = $management->save('events', null, [
        'title' => 'TEST CRUD événement',
        'description' => 'Événement temporaire de recette.',
        'starts_at' => '2027-02-01T08:00',
        'ends_at' => '2027-02-01T20:00',
        'status' => 'DRAFT',
    ], 2);
    $management->save('events', $crudEventId, [
        'title' => 'TEST CRUD événement modifié',
        'description' => 'Description actualisée.',
        'starts_at' => '2027-02-01T08:00',
        'ends_at' => '2027-02-01T20:00',
        'status' => 'DRAFT',
    ], 2);
    $check(
        $management->get('events', $crudEventId)['status'] === 'DRAFT',
        'Le formulaire de gestion doit pouvoir modifier un événement sans publier un événement vide.'
    );

    $crudVolunteerId = $management->save('volunteers', null, [
        'first_name' => 'Test',
        'last_name' => 'CRUD',
        'email' => 'test.crud.' . bin2hex(random_bytes(4)) . '@example.test',
        'password' => 'temporary-pass',
        'is_active' => '1',
    ], 2);
    $management->save('volunteers', $crudVolunteerId, [
        'first_name' => 'Test',
        'last_name' => 'Bénévole modifié',
        'email' => $management->get('volunteers', $crudVolunteerId)['email'],
        'password' => '',
        'is_active' => '1',
    ], 2);
    $check(
        $management->get('volunteers', $crudVolunteerId)['role'] === 'VOLUNTEER',
        'La gestion des bénévoles ne doit pas permettre de promouvoir un compte.'
    );
    $management->delete('volunteers', $crudVolunteerId, 2);
    $check(
        $management->get('volunteers', $crudVolunteerId) === null,
        'Un compte bénévole sans dépendance doit pouvoir être supprimé.'
    );
    $crudVolunteerId = null;

    $zeroMinimumRejected = false;
    try {
        $management->save('activities', null, [
            'event_id' => (string) $crudEventId,
            'title' => 'TEST minimum zéro refusé',
            'location' => 'Test',
            'starts_at' => '2027-02-01T10:00',
            'ends_at' => '2027-02-01T11:00',
            'min_volunteers' => '0',
            'status' => 'PLANNED',
        ], 2);
    } catch (InvalidArgumentException $exception) {
        $zeroMinimumRejected = str_contains($exception->getMessage(), 'supérieur ou égal à 1');
    }
    $check(
        $zeroMinimumRejected,
        'Le serveur doit refuser un minimum de bénévoles égal à zéro.'
    );

    $a = $management->save('activities', null, [
        'event_id' => (string) $crudEventId,
        'title' => 'TEST CRUD B1 activité A',
        'description' => '',
        'location' => 'Test',
        'starts_at' => '2027-02-01T17:00',
        'ends_at' => '2027-02-01T18:00',
        'min_volunteers' => '1',
        'status' => 'PLANNED',
    ], 2);
    $b = $management->save('activities', null, [
        'event_id' => (string) $crudEventId,
        'title' => 'TEST CRUD B1 activité B',
        'description' => '',
        'location' => 'Test',
        'starts_at' => '2027-02-01T18:00',
        'ends_at' => '2027-02-01T19:00',
        'min_volunteers' => '1',
        'status' => 'PLANNED',
    ], 2);
    $crudActivityIds[] = $a;
    $crudActivityIds[] = $b;
    $publishRefused = false;
    try {
        $management->save('events', $crudEventId, [
            'title' => 'TEST CRUD événement',
            'description' => 'Description actualisée.',
            'starts_at' => '2027-02-01T08:00',
            'ends_at' => '2027-02-01T20:00',
            'status' => 'PUBLISHED',
        ], 2);
    } catch (InvalidArgumentException $exception) {
        $publishRefused = true;
    }
    $check($publishRefused, 'Un événement ne peut pas être publié sans équipe complète.');

    $planning->assign($a, 3);
    $planning->assign($b, 3);
    $initialScheduleA = $management->get('activities', $a);
    $initialScheduleB = $management->get('activities', $b);
    $initialAssignments = $database->select(
        'assignments',
        ['id', 'activity_id', 'user_id', 'status'],
        [
            'activity_id' => [$a, $b],
            'user_id' => 3,
            'ORDER' => ['activity_id' => 'ASC'],
        ]
    );
    $check(
        $initialScheduleA['starts_at'] === '2027-02-01 17:00:00'
            && $initialScheduleA['ends_at'] === '2027-02-01 18:00:00'
            && $initialScheduleB['starts_at'] === '2027-02-01 18:00:00'
            && $initialScheduleB['ends_at'] === '2027-02-01 19:00:00'
            && count($initialAssignments) === 2
            && $initialAssignments[0]['status'] === 'ASSIGNED'
            && $initialAssignments[1]['status'] === 'ASSIGNED',
        'B1 doit autoriser les créneaux jointifs avec un même bénévole.'
    );

    SessionSecurity::start();
    $_SESSION = [
        'user' => ['id' => 2, 'role' => 'MANAGER'],
        'csrf' => 'known-test-token',
    ];
    $activityFilters = [
        'q' => 'TEST CRUD B1',
        'event_id' => $crudEventId,
        'status' => 'PLANNED',
        'from' => '2027-02-01',
        'to' => '2027-02-01',
        'sort' => 'title',
    ];
    $filteredActivitiesResponse = $webApp->handle(
        $requestFactory->createServerRequest('GET', 'http://localhost/activities')
            ->withQueryParams($activityFilters)
    );
    $filteredActivitiesHtml = (string) $filteredActivitiesResponse->getBody();
    $filteredEventsResponse = $webApp->handle(
        $requestFactory->createServerRequest(
            'GET',
            'http://localhost/events'
        )->withQueryParams([
            'q' => 'TEST CRUD événement modifié',
            'status' => 'DRAFT',
        ])
    );
    $filteredEventsHtml = (string) $filteredEventsResponse->getBody();
    $check(
        $filteredActivitiesResponse->getStatusCode() === 200
            && str_contains($filteredActivitiesHtml, 'TEST CRUD B1 activité A')
            && str_contains($filteredActivitiesHtml, 'TEST CRUD B1 activité B')
            && $filteredEventsResponse->getStatusCode() === 200
            && str_contains($filteredEventsHtml, 'TEST CRUD événement modifié')
            && str_contains($filteredEventsHtml, 'Brouillon'),
        'Les filtres d’activités et d’événements doivent s’appliquer aux résultats et afficher des états français.'
    );
    $safeScheduleResponse = $webApp->handle(
        $requestFactory->createServerRequest('POST', 'http://localhost/manage/activities/' . $b)
            ->withParsedBody([
                'csrf' => 'known-test-token',
                'event_id' => (string) $crudEventId,
                'title' => 'TEST CRUD B1 activité B',
                'description' => '',
                'location' => 'Test',
                'starts_at' => '2027-02-01T19:00',
                'ends_at' => '2027-02-01T20:00',
                'min_volunteers' => '1',
                'status' => 'PLANNED',
                'volunteer_ids_present' => '1',
                'volunteer_ids' => ['3'],
            ]),
    );
    $safeSchedule = $management->get('activities', $b);
    $safeScheduleA = $management->get('activities', $a);
    $safeAssignments = $database->select(
        'assignments',
        ['id', 'activity_id', 'user_id', 'status'],
        [
            'activity_id' => [$a, $b],
            'user_id' => 3,
            'ORDER' => ['activity_id' => 'ASC'],
        ]
    );
    $check(
        $safeScheduleResponse->getStatusCode() === 303
            && $safeScheduleResponse->getHeaderLine('Location') === '/activities'
            && $safeScheduleA['starts_at'] === $initialScheduleA['starts_at']
            && $safeScheduleA['ends_at'] === $initialScheduleA['ends_at']
            && $safeSchedule['starts_at'] === '2027-02-01 19:00:00'
            && $safeSchedule['ends_at'] === '2027-02-01 20:00:00'
            && $safeSchedule['status'] === 'PLANNED'
            && $safeAssignments === $initialAssignments,
        'Une modification sans conflit doit être persistée sans perdre les affectations.'
    );

    $beforeRejectedScheduleA = $management->get('activities', $a);
    $beforeRejectedSchedule = $management->get('activities', $b);
    $beforeRejectedAssignments = $database->select(
        'assignments',
        ['id', 'activity_id', 'user_id', 'status'],
        [
            'activity_id' => [$a, $b],
            'user_id' => 3,
            'ORDER' => ['activity_id' => 'ASC'],
        ]
    );
    $overlapResponse = $webApp->handle(
        $requestFactory->createServerRequest('POST', 'http://localhost/manage/activities/' . $b)
            ->withParsedBody([
                'csrf' => 'known-test-token',
                'event_id' => (string) $crudEventId,
                'title' => 'TEST CRUD B1 activité B',
                'description' => '',
                'location' => 'Test',
                'starts_at' => '2027-02-01T17:30',
                'ends_at' => '2027-02-01T18:30',
                'min_volunteers' => '1',
                'status' => 'PLANNED',
                'volunteer_ids_present' => '1',
                'volunteer_ids' => ['3'],
            ]),
    );
    $afterRejectedScheduleA = $management->get('activities', $a);
    $afterRejectedSchedule = $management->get('activities', $b);
    $afterRejectedAssignments = $database->select(
        'assignments',
        ['id', 'activity_id', 'user_id', 'status'],
        [
            'activity_id' => [$a, $b],
            'user_id' => 3,
            'ORDER' => ['activity_id' => 'ASC'],
        ]
    );
    $check(
        $overlapResponse->getStatusCode() === 303
            && $overlapResponse->getHeaderLine('Location') === '/manage/activities/' . $b . '/edit'
            && str_contains((string) ($_SESSION['management_flash'] ?? ''), 'B1')
            && $afterRejectedScheduleA['starts_at'] === $beforeRejectedScheduleA['starts_at']
            && $afterRejectedScheduleA['ends_at'] === $beforeRejectedScheduleA['ends_at']
            && $afterRejectedScheduleA['status'] === $beforeRejectedScheduleA['status']
            && $afterRejectedSchedule['starts_at'] === $beforeRejectedSchedule['starts_at']
            && $afterRejectedSchedule['ends_at'] === $beforeRejectedSchedule['ends_at']
            && $afterRejectedSchedule['status'] === $beforeRejectedSchedule['status']
            && $afterRejectedAssignments === $beforeRejectedAssignments,
        'Le POST refusé par B1 doit préserver horaires et affectations déjà persistés.'
    );
    $testOutput[] = 'B1 POST /manage/activities/' . $b
        . ': événement=' . $crudEventId
        . ', A=' . $a . ' [17:00-18:00], B=' . $b . ' [18:00-19:00], bénévole=3; '
        . 'affectations=' . $initialAssignments[0]['id'] . ','
        . $initialAssignments[1]['id'] . '; '
        . 'jointif accepté; déplacement B à 19:00-20:00 persisté, '
        . 'puis chevauchement demandé 17:30-18:30 refusé (HTTP '
        . $overlapResponse->getStatusCode() . ') sans changement SQL.';
    $_SESSION = [];
    session_destroy();

    $management->save('activities', $a, [
        'event_id' => (string) $crudEventId,
        'title' => 'TEST CRUD B1 activité A',
        'description' => '',
        'location' => 'Test',
        'starts_at' => '2027-02-01T17:00',
        'ends_at' => '2027-02-01T18:00',
        'min_volunteers' => '1',
        'status' => 'READY',
    ], 2);
    $check(
        $management->get('activities', $a)['status'] === 'READY',
        'Une activité au seuil peut être déclarée prête via le formulaire.'
    );
    $b5EditRefused = false;
    try {
        $management->save('activities', $b, [
            'event_id' => (string) $crudEventId,
            'title' => 'TEST CRUD B1 activité B',
            'description' => '',
            'location' => 'Test',
            'starts_at' => '2027-02-01T19:00',
            'ends_at' => '2027-02-01T20:00',
            'min_volunteers' => '2',
            'status' => 'READY',
        ], 2);
    } catch (InvalidArgumentException $exception) {
        $b5EditRefused = str_contains($exception->getMessage(), 'B5');
    }
    $check($b5EditRefused, 'Le formulaire doit préserver B5 lors d’un changement de seuil.');

    $editConflictRefused = false;
    try {
        $management->save('activities', $a, [
            'event_id' => (string) $crudEventId,
            'title' => 'TEST CRUD B1 activité A',
            'description' => '',
            'location' => 'Test',
            'starts_at' => '2027-02-01T18:30',
            'ends_at' => '2027-02-01T19:30',
            'min_volunteers' => '1',
            'status' => 'PLANNED',
        ], 2);
    } catch (InvalidArgumentException $exception) {
        $editConflictRefused = str_contains($exception->getMessage(), 'B1');
    }
    $check($editConflictRefused, 'La modification d’un horaire doit préserver B1.');

    $management->save('events', $crudEventId, [
        'title' => 'TEST CRUD événement',
        'description' => 'Description actualisée.',
        'starts_at' => '2027-02-01T08:00',
        'ends_at' => '2027-02-01T20:00',
        'status' => 'PUBLISHED',
    ], 2);
    $check(
        $management->get('events', $crudEventId)['status'] === 'PUBLISHED',
        'Un événement avec toutes ses activités pourvues peut être publié.'
    );
    $assignmentToRemove = $database->get('assignments', 'id', [
        'activity_id' => $b,
        'user_id' => 3,
        'status' => 'ASSIGNED',
    ]);
    $planning->unassign((int) $assignmentToRemove);
    $check(
        $management->get('events', $crudEventId)['status'] === 'DRAFT',
        'Le retrait du dernier bénévole requis retire la publication de l’événement.'
    );

    $equipment = $management->save('equipment', null, [
        'name' => 'TEST CRUD stock B3',
        'quantity' => '1',
        'status' => 'AVAILABLE',
    ], 2);
    $crudEquipmentId = $equipment;
    $stockActivity = $management->save('activities', null, [
        'event_id' => (string) $crudEventId,
        'title' => 'TEST CRUD activité B3',
        'description' => '',
        'location' => 'Test',
        'starts_at' => '2027-02-02T10:00',
        'ends_at' => '2027-02-02T12:00',
        'min_volunteers' => '1',
        'status' => 'PLANNED',
    ], 2);
    $crudActivityIds[] = $stockActivity;
    $management->save('activities', $stockActivity, [
        'event_id' => (string) $crudEventId,
        'title' => 'TEST CRUD activité B3',
        'description' => '',
        'location' => 'Test',
        'starts_at' => '2027-02-02T10:00',
        'ends_at' => '2027-02-02T12:00',
        'min_volunteers' => '1',
        'status' => 'PLANNED',
        'volunteer_ids_present' => '1',
        'volunteer_ids' => ['6'],
    ], 2);
    $check(
        $database->count('assignments', [
            'activity_id' => (int) $stockActivity,
            'user_id' => 6,
            'status' => 'ASSIGNED',
        ]) === 1,
        'Le formulaire d’activité doit sauvegarder les bénévoles sélectionnés.'
    );
    $allocation = $planning->allocate($stockActivity, $crudEquipmentId, 1);
    $crudAllocationIds[] = (int) $allocation['id'];

    SessionSecurity::start();
    $_SESSION = [
        'user' => ['id' => 2, 'role' => 'MANAGER'],
        'csrf' => 'known-test-token',
    ];
    $assignResponse = $planningController->webAssign(
        $requestFactory->createServerRequest('POST', '/activities/' . $stockActivity . '/assignments')
            ->withParsedBody(['user_id' => '3', 'csrf' => 'known-test-token']),
        $response(),
        ['activityId' => (string) $stockActivity]
    );
    $check($assignResponse->getStatusCode() === 303, 'La fiche activité doit permettre une affectation protégée CSRF.');
    $webAssignmentId = (int) $database->get('assignments', 'id', [
        'activity_id' => $stockActivity,
        'user_id' => 3,
        'status' => 'ASSIGNED',
    ]);
    $unassignResponse = $planningController->webUnassign(
        $requestFactory->createServerRequest('POST', '/assignments/' . $webAssignmentId . '/cancel')
            ->withParsedBody(['csrf' => 'known-test-token']),
        $response(),
        ['id' => (string) $webAssignmentId]
    );
    $check(
        $unassignResponse->getStatusCode() === 303
            && $database->get('assignments', 'status', ['id' => $webAssignmentId]) === 'CANCELLED',
        'La fiche activité doit persister le retrait d’une affectation.'
    );

    $webEquipmentId = $management->save('equipment', null, [
        'name' => 'TEST CRUD matériel web',
        'quantity' => '1',
        'status' => 'AVAILABLE',
    ], 2);
    $allocateResponse = $planningController->webAllocate(
        $requestFactory->createServerRequest('POST', '/activities/' . $stockActivity . '/equipment-allocations')
            ->withParsedBody([
                'equipment_id' => (string) $webEquipmentId,
                'quantity' => '1',
                'csrf' => 'known-test-token',
            ]),
        $response(),
        ['activityId' => (string) $stockActivity]
    );
    $webAllocationId = (int) $database->get('equipment_allocations', 'id', [
        'activity_id' => $stockActivity,
        'equipment_id' => $webEquipmentId,
    ]);
    $cancelWebAllocation = $planningController->webCancelAllocation(
        $requestFactory->createServerRequest('POST', '/equipment-allocations/' . $webAllocationId . '/cancel')
            ->withParsedBody(['csrf' => 'known-test-token']),
        $response(),
        ['id' => (string) $webAllocationId]
    );
    $check(
        $allocateResponse->getStatusCode() === 303
            && $cancelWebAllocation->getStatusCode() === 303
            && $database->get('equipment_allocations', 'status', ['id' => $webAllocationId]) === 'CANCELLED',
        'La fiche activité doit permettre de réserver et d’annuler du matériel.'
    );
    $_SESSION = [];
    session_destroy();

    $stockEditRefused = false;
    try {
        $management->save('equipment', $crudEquipmentId, [
            'name' => 'TEST CRUD stock B3',
            'quantity' => '0',
            'status' => 'AVAILABLE',
        ], 2);
    } catch (InvalidArgumentException $exception) {
        $stockEditRefused = true;
    }
    $check($stockEditRefused, 'La modification de l’inventaire doit préserver B3.');
    $planning->cancelAllocation((int) $allocation['id']);
    $reactivatedAllocation = $planning->allocate($stockActivity, $crudEquipmentId, 1);
    $check(
        (int) $reactivatedAllocation['id'] === (int) $allocation['id']
            && $reactivatedAllocation['status'] === 'APPROVED',
        'Une réservation annulée doit pouvoir être réactivée sans contourner B3.'
    );
    $planning->cancelAllocation((int) $allocation['id']);
    $management->save('equipment', $crudEquipmentId, [
        'name' => 'TEST CRUD stock B3',
        'quantity' => '0',
        'status' => 'AVAILABLE',
    ], 2);
    $check(
        (int) $management->get('equipment', $crudEquipmentId)['quantity'] === 0,
        'La capacité redevient modifiable après annulation de la réservation.'
    );

    $incident = $management->save('incidents', null, [
        'activity_id' => (string) $stockActivity,
        'title' => 'TEST CRUD incident',
        'description' => 'Incident temporaire de recette.',
        'status' => 'OPEN',
    ], 2);
    $crudIncidentId = $incident;
    $management->save('incidents', $incident, [
        'activity_id' => (string) $stockActivity,
        'title' => 'TEST CRUD incident résolu',
        'description' => 'Mise à jour de la recette.',
        'status' => 'RESOLVED',
    ], 2);
    $check(
        $management->get('incidents', $incident)['resolved_at'] !== null,
        'La modification d’un incident résolu doit enregistrer sa date de résolution.'
    );
    $management->delete('incidents', $incident, 2);
    $check(
        $management->get('incidents', $incident) === null,
        'Un incident doit pouvoir être supprimé.'
    );
    $crudIncidentId = null;

    $eventDeleteRefused = false;
    try {
        $management->delete('events', $crudEventId, 2);
    } catch (InvalidArgumentException $exception) {
        $eventDeleteRefused = str_contains($exception->getMessage(), 'Suppression impossible');
    }
    $check($eventDeleteRefused, 'La suppression d’un événement référencé doit être refusée.');
    $deletableEventId = $management->save('events', null, [
        'title' => 'TEST CRUD événement à supprimer',
        'description' => '',
        'starts_at' => '2027-03-01T08:00',
        'ends_at' => '2027-03-01T20:00',
        'status' => 'DRAFT',
    ], 2);
    SessionSecurity::start();
    $_SESSION = [
        'user' => ['id' => 2, 'role' => 'MANAGER'],
        'csrf' => 'known-test-token',
    ];
    $emptyEventResponse = $webApp->handle(
        $requestFactory->createServerRequest(
            'GET',
            'http://localhost/events'
        )->withQueryParams(['q' => 'TEST CRUD événement à supprimer'])
    );
    $check(
        $emptyEventResponse->getStatusCode() === 200
            && str_contains((string) $emptyEventResponse->getBody(), '0 activité')
            && str_contains((string) $emptyEventResponse->getBody(), 'À compléter'),
        'Un événement sans activité doit être signalé comme incomplet dans sa liste.'
    );
    $management->delete('events', $deletableEventId, 2);
    $check(
        $management->get('events', $deletableEventId) === null,
        'Un événement sans activité doit pouvoir être supprimé.'
    );
    $deletableEventId = null;

    $deletableActivityId = $management->save('activities', null, [
        'event_id' => (string) $crudEventId,
        'title' => 'TEST CRUD activité à supprimer',
        'description' => '',
        'location' => 'Test',
        'starts_at' => '2027-02-04T10:00',
        'ends_at' => '2027-02-04T12:00',
        'min_volunteers' => '1',
        'status' => 'PLANNED',
    ], 2);
    $database->insert('assignments', [
        'activity_id' => $deletableActivityId,
        'user_id' => 3,
        'status' => 'ASSIGNED',
    ]);
    $cascadeAssignmentId = (int) $database->id();
    $database->insert('equipment_allocations', [
        'activity_id' => $deletableActivityId,
        'equipment_id' => $crudEquipmentId,
        'quantity_requested' => 1,
        'status' => 'CANCELLED',
    ]);
    $cascadeAllocationId = (int) $database->id();
    $database->insert('incidents', [
        'activity_id' => $deletableActivityId,
        'reported_by' => 2,
        'title' => 'TEST incident lié à supprimer',
        'description' => 'Incident temporaire de recette.',
        'status' => 'RESOLVED',
    ]);
    $cascadeIncidentId = (int) $database->id();
    $management->delete('activities', $deletableActivityId, 2);
    $deletionAudit = $database->select('audit_logs', ['action', 'details'], [
        'entity_type' => 'ACTIVITY',
        'entity_id' => $deletableActivityId,
        'ORDER' => ['id' => 'DESC'],
        'LIMIT' => 1,
    ]);
    $check(
        $management->get('activities', $deletableActivityId) === null
            && $database->count('assignments', ['id' => $cascadeAssignmentId]) === 0
            && $database->count('equipment_allocations', ['id' => $cascadeAllocationId]) === 0
            && $database->count('incidents', ['id' => $cascadeIncidentId]) === 0
            && ($deletionAudit[0]['action'] ?? null) === 'DELETED',
        'La suppression d’une activité doit effacer ses dépendances et conserver une trace d’audit.'
    );
    $deletableActivityId = null;

    $deletableEquipmentId = $management->save('equipment', null, [
        'name' => 'TEST CRUD matériel à supprimer',
        'quantity' => '1',
        'status' => 'AVAILABLE',
    ], 2);
    $management->delete('equipment', $deletableEquipmentId, 2);
    $check(
        $management->get('equipment', $deletableEquipmentId) === null,
        'Un matériel sans réservation doit pouvoir être supprimé.'
    );
    $deletableEquipmentId = null;
    $testOutput[] = 'CRUD : créations, modifications, suppression en cascade auditée, B1/B3 verts.';
} finally {
    if ($crudIncidentId !== null) {
        $database->delete('incidents', ['id' => $crudIncidentId]);
    }
    if ($crudAllocationIds !== []) {
        $database->delete('equipment_allocations', ['id' => $crudAllocationIds]);
    }
    if ($webAllocationId !== null) {
        $database->delete('equipment_allocations', ['id' => $webAllocationId]);
    }
    if ($crudActivityIds !== []) {
        $database->delete('assignments', ['activity_id' => $crudActivityIds]);
        $database->delete('incidents', ['activity_id' => $crudActivityIds]);
        $database->delete('activities', ['id' => $crudActivityIds]);
    }
    if ($deletableActivityId !== null) {
        $database->delete('assignments', ['activity_id' => $deletableActivityId]);
        $database->delete('equipment_allocations', ['activity_id' => $deletableActivityId]);
        $database->delete('incidents', ['activity_id' => $deletableActivityId]);
        $database->delete('activities', ['id' => $deletableActivityId]);
    }
    if ($crudEquipmentId !== null) {
        $database->delete('equipment', ['id' => $crudEquipmentId]);
    }
    if ($webEquipmentId !== null) {
        $database->delete('equipment', ['id' => $webEquipmentId]);
    }
    if ($deletableEquipmentId !== null) {
        $database->delete('equipment', ['id' => $deletableEquipmentId]);
    }
    if ($crudVolunteerId !== null) {
        $database->delete('users', ['id' => $crudVolunteerId]);
    }
    if ($deletableEventId !== null) {
        $database->delete('events', ['id' => $deletableEventId]);
    }
    if ($crudEventId !== null) {
        $database->delete('events', ['id' => $crudEventId]);
    }
}

foreach ($testOutput as $output) {
    echo $output . PHP_EOL;
}
echo "Règles métier : Auth + CRUD + B1 + B3 + B5 verts.\n";
