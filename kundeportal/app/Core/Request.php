<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = is_string($path) ? $path : '/';
        $prefix = rtrim((string) parse_url((string) Config::get('base_url'), PHP_URL_PATH), '/');
        if ($prefix !== '' && ($path === $prefix || str_starts_with($path, $prefix . '/'))) {
            $path = substr($path, strlen($prefix));
        }
        return '/' . trim($path, '/');
    }

    public function input(string $name, string $default = ''): string
    {
        $value = $_POST[$name] ?? $default;
        return is_string($value) ? $value : $default;
    }

    public function inputArray(string $name): array
    {
        $value = $_POST[$name] ?? [];
        return is_array($value) ? array_values($value) : [$value];
    }

    public function uploads(string $name): array
    {
        $value = $_FILES[$name] ?? [];
        return is_array($value) ? $value : [];
    }

    public function query(string $name, string $default = ''): string
    {
        $value = $_GET[$name] ?? $default;
        return is_string($value) ? $value : $default;
    }

    public function queryArray(string $name): array
    {
        $value=$_GET[$name]??[];return is_array($value)?array_values($value):[$value];
    }

    public function ip(): string
    {
        // Stol ikke på klientens X-Forwarded-For-header.
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
    }
}
