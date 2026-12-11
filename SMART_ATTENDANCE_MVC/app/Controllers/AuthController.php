<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\User;

final class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::check()) $this->redirect('/');
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify();
            $email = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $user = (new User())->findByEmail($email);
            if ($user && password_verify($password, $user['password_hash'])) {
                Auth::login($user);
                $this->redirect('/');
            }
            $error = 'Email hoặc mật khẩu không chính xác.';
        }
        $this->view('auth/login', compact('error'));
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); return; }
        Csrf::verify();
        Auth::logout();
        $this->redirect('/login');
    }
}
