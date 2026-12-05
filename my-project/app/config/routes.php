<?php

use app\controllers\ApiExampleController;
use app\controllers\ChambreController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function (Router $router) use ($app) {

	$router->get('/', function () use ($app) {
		$app->render('welcome', ['message' => 'You are gonna do great things!']);
	});

	$router->get('/hello-world/@name', function ($name) {
		echo '<h1>Hello world! Oh hey ' . $name . '!</h1>';
	});

	$router->group('/api', function () use ($router) {
		$router->get('/users', [ApiExampleController::class, 'getUsers']);
		$router->get('/users/@id:[0-9]', [ApiExampleController::class, 'getUser']);
		$router->post('/users/@id:[0-9]', [ApiExampleController::class, 'updateUser']);
	});

	$router->get('/chambres', [ChambreController::class, 'index']);
	$router->get('/chambres/create', [ChambreController::class, 'create']);
	$router->post('/chambres', [ChambreController::class, 'store']);
	$router->get('/chambres/@id:[0-9]+', [ChambreController::class, 'show']);
	$router->get('/chambres/@id:[0-9]+/edit', [ChambreController::class, 'edit']);
	$router->post('/chambres/@id:[0-9]+/update', [ChambreController::class, 'update']);
	$router->post('/chambres/@id:[0-9]+/delete', [ChambreController::class, 'destroy']);

	
}, [SecurityHeadersMiddleware::class]);
