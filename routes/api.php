<?php

declare(strict_types=1);

use App\Controller\EquipmentController;
use App\Controller\AuthController;
use App\Controller\PlanningController;
use App\Http\JsonResponder;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return static function (
    App $app,
    EquipmentController $controller,
    AuthController $authController,
    PlanningController $planningController
): void {
    $app->group('/api', function (RouteCollectorProxy $group) use ($controller, $authController, $planningController): void {
        $group->get('/health', function (
            Request $request,
            Response $response
        ): Response {
            return JsonResponder::respond($response, [
                'status' => 'ok',
                'service' => 'backstage-orpheopolis',
            ]);
        });

        $group->get('/csrf', [$authController, 'apiCsrf']);
        $group->get('/equipment', [$controller, 'apiIndex']);
        $group->get('/equipment/late-returns', [$controller, 'apiLateReturns']);
        $group->get('/equipment/{id:[0-9]+}', [$controller, 'apiShow']);
        $group->post('/equipment', [$controller, 'apiCreate']);
        $group->get('/program', [$controller, 'apiProgram']);
        $group->post('/assignments', [$planningController, 'apiAssign']);
        $group->post('/assignments/{id:[0-9]+}/cancel', [$planningController, 'apiUnassign']);
        $group->post('/equipment-allocations', [$planningController, 'apiAllocate']);
        $group->post('/equipment-allocations/{id:[0-9]+}/cancel', [$planningController, 'apiCancelAllocation']);
        $group->post('/activities/{id:[0-9]+}/ready', [$planningController, 'apiMarkReady']);
    });
};
