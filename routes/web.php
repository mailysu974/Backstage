<?php

declare(strict_types=1);

use App\Controller\EquipmentController;
use App\Controller\AuthController;
use App\Controller\ManagementController;
use App\Controller\PlanningController;
use App\Controller\SiteController;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;

return static function (
    App $app,
    EquipmentController $controller,
    AuthController $authController,
    PlanningController $planningController,
    SiteController $siteController,
    ManagementController $managementController
): void {
    $app->get('/', [$controller, 'index']);
    $app->get('/login', [$authController, 'loginForm']);
    $app->post('/login', [$authController, 'login']);
    $app->post('/logout', [$authController, 'logout']);
    $app->get('/accueil', [$siteController, 'accueil']);
    $app->get('/events', [$siteController, 'events']);
    $app->get('/activities', [$siteController, 'activities']);
    $app->get('/activities/{id:[0-9]+}', [$siteController, 'activity']);
    $app->get('/programme/{id:[0-9]+}', [$siteController, 'publicActivity']);
    $app->get('/volunteers', [$siteController, 'volunteers']);
    $app->get('/equipment', [$siteController, 'equipment']);
    $app->get('/incidents', [$siteController, 'incidents']);
    $app->get('/dashboard', [$planningController, 'dashboard']);

    $app->get('/manage/{resource}/new', [$managementController, 'form']);
    $app->get('/manage/{resource}/{id:[0-9]+}/edit', [$managementController, 'form']);
    $app->post('/manage/{resource}', [$managementController, 'create']);
    $app->post('/manage/{resource}/{id:[0-9]+}', [$managementController, 'update']);
    $app->post('/manage/{resource}/{id:[0-9]+}/delete', [$managementController, 'delete']);

    $app->post('/activities/{activityId:[0-9]+}/assignments', [$planningController, 'webAssign']);
    $app->post('/assignments/{id:[0-9]+}/cancel', [$planningController, 'webUnassign']);
    $app->post('/activities/{activityId:[0-9]+}/equipment-allocations', [$planningController, 'webAllocate']);
    $app->post('/equipment-allocations/{id:[0-9]+}/cancel', [$planningController, 'webCancelAllocation']);
    $app->post('/activities/{id:[0-9]+}/ready', [$planningController, 'webMarkReady']);

    $app->post('/equipment', [$controller, 'webCreate']);

    $app->get('/hello/{name}', function (
        Request $request,
        Response $response,
        array $args
    ): Response {
        $name = htmlspecialchars(
            (string) ($args['name'] ?? 'inconnu'),
            ENT_QUOTES,
            'UTF-8'
        );

        $response->getBody()->write(
            '<h1>Bonjour ' . $name . '</h1>'
            . '<p>Cette route montre un paramètre dynamique Slim.</p>'
        );

        return $response;
    });
};
