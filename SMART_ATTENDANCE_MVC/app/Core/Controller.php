<?php
declare(strict_types=1);
namespace App\Core;

abstract class Controller
{
    protected function view(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require dirname(__DIR__) . '/Views/' . $view . '.php';
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash_' . $type] = $message;
    }

    protected function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function postString(string $key, string $default = ''): string
    {
        return trim((string)($_POST[$key] ?? $default));
    }

    protected function postInt(string $key, ?int $default = null): ?int
    {
        $val = $_POST[$key] ?? null;
        if ($val === null || $val === '') {
            return $default;
        }
        return (int)$val;
    }

    protected function postFloat(string $key, ?float $default = null): ?float
    {
        $val = $_POST[$key] ?? null;
        if ($val === null || $val === '') {
            return $default;
        }
        return (float)$val;
    }

    protected function queryString(string $key, string $default = ''): string
    {
        return trim((string)($_GET[$key] ?? $default));
    }

    protected function queryInt(string $key, ?int $default = null): ?int
    {
        $val = $_GET[$key] ?? null;
        if ($val === null || $val === '') {
            return $default;
        }
        return (int)$val;
    }

    protected function requireEmployeeId(): int
    {
        $eid = Auth::employeeId();
        if (!$eid) {
            Auth::forbidden('Tài khoản này chưa được liên kết với hồ sơ nhân viên.');
        }
        return $eid;
    }
}
