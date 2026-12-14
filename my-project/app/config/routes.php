<?php

use app\controllers\ApiExampleController;
use app\controllers\ChambreController;
use app\controllers\AuthController;
use app\controllers\UserController;
use app\controllers\ClientEspaceController;
use app\controllers\ReservationController;
use app\controllers\ClientController;
use app\controllers\AdminDashboardController;
use app\controllers\ProfileController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\IdempotencyMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function (Router $router) use ($app) {

	// $router->get('/', function () use ($app) {
	// 	$app->render('welcome', ['message' => 'You are gonna do great things!']);
	// });

	$router->get('/hello-world/@name', function ($name) {
		echo '<h1>Hello world! Oh hey ' . $name . '!</h1>';
	});

	$router->group('/api', function () use ($router) {
		$router->get('/users', [ApiExampleController::class, 'getUsers']);
		$router->get('/users/@id:[0-9]+', [ApiExampleController::class, 'getUser']);
		$router->post('/users/@id:[0-9]+', [ApiExampleController::class, 'updateUser']);
	});

	$router->get('/chambres', [ChambreController::class, 'index']);
	$router->get('/chambres/create', [ChambreController::class, 'create']);
	$router->post('/chambres', [ChambreController::class, 'store']);
	$router->get('/chambres/@id:[0-9]+', [ChambreController::class, 'show']);
	$router->get('/chambres/@id:[0-9]+/edit', [ChambreController::class, 'edit']);
	$router->post('/chambres/@id:[0-9]+/update', [ChambreController::class, 'update']);
	$router->post('/chambres/@id:[0-9]+/delete', [ChambreController::class, 'destroy']);
	$router->post('/chambres/@id:[0-9]+/force-delete', [ChambreController::class, 'forceDestroy']);

	$router->get('/login', [AuthController::class, 'showLogin']);
	$router->post('/login', [AuthController::class, 'login']);
	$router->get('/register', [AuthController::class, 'showRegister']);
	$router->post('/register', [AuthController::class, 'register']);
	$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
	$router->post('/forgot-password', [AuthController::class, 'forgotPassword']);
	$router->get('/reset-password/@token', [AuthController::class, 'showResetPassword']);
	$router->post('/reset-password/@token', [AuthController::class, 'resetPassword']);
	$router->post('/logout', [AuthController::class, 'logout']);

	$router->get('/users', [UserController::class, 'index']);
	$router->get('/users/create', [UserController::class, 'create']);
	$router->post('/users', [UserController::class, 'store']);
	$router->get('/users/@id:[0-9]+/edit', [UserController::class, 'edit']);
	$router->post('/users/@id:[0-9]+/update', [UserController::class, 'update']);
	$router->post('/users/@id:[0-9]+/delete', [UserController::class, 'destroy']);
	$router->post('/users/@id:[0-9]+/force-delete', [UserController::class, 'forceDestroy']);


	$router->get('/clients', [ClientController::class, 'index']);
	$router->get('/clients/create', [ClientController::class, 'create']);
	$router->post('/clients', [ClientController::class, 'store']);
	$router->get('/clients/@id:[0-9]+/edit', [ClientController::class, 'edit']);
	$router->post('/clients/@id:[0-9]+/update', [ClientController::class, 'update']);
	$router->post('/clients/@id:[0-9]+/delete', [ClientController::class, 'destroy']);
	$router->post('/clients/@id:[0-9]+/force-delete', [ClientController::class, 'forceDestroy']);


	$router->get('/', [ChambreController::class, 'index']);
	$router->get('/reserver/@id:[0-9]+', [ClientEspaceController::class, 'createReservation']);
	$router->get('/panier-reservation', [ClientEspaceController::class, 'showReservationCart']);
	$router->post('/panier-reservation/ajouter', [ClientEspaceController::class, 'addReservationToCart']);
	$router->post('/panier-reservation/@groupId:[a-zA-Z0-9-]+/lignes/@lineId:[0-9]+/supprimer', [ClientEspaceController::class, 'removeReservationFromCart']);
	$router->post('/panier-reservation/@groupId:[a-zA-Z0-9-]+/confirmer', [ClientEspaceController::class, 'confirmReservationCart']);
	$router->get('/reservations/groupe/@groupId:[a-zA-Z0-9-]+', [ReservationController::class, 'showGroup']);
	$router->post('/reservations/groupe/@groupId:[a-zA-Z0-9-]+/annuler', [ReservationController::class, 'cancelGroup']);
	$router->get('/reservations', [ReservationController::class, 'index']);
	$router->post('/reservations/@id:[0-9]+/confirmer', [ReservationController::class, 'confirmer']);
	$router->post('/reservations/@id:[0-9]+/annuler', [ReservationController::class, 'annuler']);
	$router->get('/mes-reservations', [ClientEspaceController::class, 'mesReservations']);
	$router->post('/mes-reservations/@id:[0-9]+/annuler', [ClientEspaceController::class, 'annulerReservation']);
	$router->get('/profil', [ProfileController::class, 'show']);
	$router->post('/profil', [ProfileController::class, 'updateIdentity']);
	$router->post('/profil/email', [ProfileController::class, 'requestEmailChange']);
	$router->post('/profil/password', [ProfileController::class, 'updatePassword']);
	$router->get('/verify-email-change/@token', [ProfileController::class, 'confirmEmailChange']);

	$router->get('/admin/dashboard', [AdminDashboardController::class, 'index']);
	$router->get('/admin/journal', [AdminDashboardController::class, 'auditLogs']);
	$router->get('/admin/audit-logs', [AdminDashboardController::class, 'auditLogs']);

	$router->get('/verify-email', [AuthController::class, 'verifyEmail']);
	$router->post('/resend-verification', [AuthController::class, 'resendVerification']);

	$router->get('/corbeille', [AdminDashboardController::class, 'trash']);
	$router->post('/corbeille/@type:[a-z]+/@id:[0-9]+/restaurer', [AdminDashboardController::class, 'restoreTrashItem']);
	$router->post('/corbeille/@type:[a-z]+/@id:[0-9]+/supprimer-definitivement', [AdminDashboardController::class, 'forceDeleteTrashItem']);

	$router->post('/profil/preferences', [ProfileController::class, 'updatePreferences']);
	$router->get('/preferences', [ProfileController::class, 'showPreferences']);
	$router->post('/preferences', [ProfileController::class, 'updatePreferences']);
	$router->post('/langue', [ProfileController::class, 'updateLanguage']);

}, [SecurityHeadersMiddleware::class, IdempotencyMiddleware::class]);