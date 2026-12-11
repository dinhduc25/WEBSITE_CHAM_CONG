<?php
declare(strict_types=1);
namespace App\Core;

final class Router
{
    /** @var array<string, list<array{pattern:string, regex:string, params:list<string>, handler:array}>> */
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, array $handler): void
    {
        $norm = $this->normalize($path);
        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m) use (&$params): string {
            $params[] = $m[1];
            return '([^/]+)';
        }, $norm);
        $this->routes[$method][] = [
            'pattern' => $norm,
            'regex' => '#^' . $regex . '$#',
            'params' => $params,
            'handler' => $handler,
        ];
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = $this->normalize($path);

        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                array_shift($matches);
                [$class, $action] = $route['handler'];
                $args = array_map(static fn(string $v): string => urldecode($v), $matches);
                (new $class())->$action(...$args);
                return;
            }
        }

        http_response_code(404);
        $title = '404 - Không tìm thấy trang';
        $message = 'Đường dẫn bạn truy cập không tồn tại hoặc đã bị thay đổi.';
        require dirname(__DIR__) . '/Views/errors/http.php';
    }
}
