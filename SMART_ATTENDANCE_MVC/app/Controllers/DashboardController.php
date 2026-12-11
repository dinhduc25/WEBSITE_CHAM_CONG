<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;

final class DashboardController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $this->view('dashboard/index', ['user' => Auth::user()]);
    }
}
