<?php
use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\CompanyController;
use App\Controllers\EmployeeController;

$router = new Router();
$router->get('/', [DashboardController::class, 'index']);
$router->get('/login', [AuthController::class, 'login']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/companies', [CompanyController::class, 'index']);
$router->post('/companies', [CompanyController::class, 'store']);
$router->get('/employees', [EmployeeController::class, 'index']);
return $router;
