<?php
declare(strict_types=1);
namespace App\Core;

final class Auth
{
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function check(): bool { return self::user() !== null; }
    public static function id(): ?int { return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null; }
    public static function companyId(): ?int { return isset($_SESSION['user']['company_id']) ? (int)$_SESSION['user']['company_id'] : null; }
    public static function role(): ?string { return $_SESSION['user']['role'] ?? null; }
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$user['id'], 'company_id' => $user['company_id'] ? (int)$user['company_id'] : null,
            'employee_id' => $user['employee_id'] ? (int)$user['employee_id'] : null,
            'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']
        ];
    }
    public static function logout(): void { unset($_SESSION['user']); session_regenerate_id(true); }
    public static function requireLogin(): void
    {
        if (!self::check()) { header('Location: /login'); exit; }
    }
    public static function requireRoles(array $roles): void
    {
        self::requireLogin();
        if (!in_array(self::role(), $roles, true)) { http_response_code(403); exit('403 - Bạn không có quyền truy cập'); }
    }
}
