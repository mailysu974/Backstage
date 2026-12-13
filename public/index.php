<?php

declare(strict_types=1);

use App\Controller\EquipmentController;
use App\Controller\AuthController;
use App\Controller\ManagementController;
use App\Controller\PlanningController;
use App\Controller\SiteController;
use App\Database\DatabaseFactory;
use App\Http\ViewRenderer;
use App\Repository\EquipmentRepository;
use App\Repository\ProgramRepository;
use App\Repository\AuthRepository;
use App\Repository\PlanningRepository;
use App\Repository\ManagementRepository;
use App\Service\EquipmentService;
use App\Service\ProgramService;
use App\Service\AuthService;
use App\Service\PlanningService;
use App\Service\ManagementService;
use Dotenv\Dotenv;
use Slim\Factory\AppFactory;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);

Dotenv::createImmutable($root)->safeLoad();

$settings = require $root . '/config/settings.php';

$app = AppFactory::create();

$database = DatabaseFactory::create($settings['database']);
$repository = new EquipmentRepository($database);
$service = new EquipmentService($repository);
$programRepository = new ProgramRepository($database);
$programService = new ProgramService($programRepository);
$renderer = new ViewRenderer($root . '/templates');
$controller = new EquipmentController($service, $programService, $renderer);
$authRepository = new AuthRepository($database);
$authService = new AuthService($authRepository);
$authController = new AuthController($authService, $renderer);
$planningRepository = new PlanningRepository($database);
$planningService = new PlanningService($planningRepository);
$planningController = new PlanningController($planningService, $programService, $renderer);
$managementService = new ManagementService(new ManagementRepository($database), $service, $planningService);
$managementController = new ManagementController($managementService, $renderer);
$siteController = new SiteController(
    $database,
    $renderer,
    $planningService,
    $managementService,
    $programService
);

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(
    $settings['app']['debug'],
    true,
    true
);

(require $root . '/routes/web.php')(
    $app,
    $controller,
    $authController,
    $planningController,
    $siteController,
    $managementController
);
(require $root . '/routes/api.php')($app, $controller, $authController, $planningController);

$app->run();
