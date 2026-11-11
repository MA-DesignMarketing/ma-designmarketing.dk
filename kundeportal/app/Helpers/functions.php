<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return rtrim((string) App\Core\Config::get('base_url'), '/') . '/' . ltrim($path, '/');
}

function kr(float|int $amount): string
{
    return number_format($amount, 0, ',', '.') . ' kr.';
}

function danish_date(?string $value): string
{
    if ($value === null || $value === '') {
        return 'Ikke angivet';
    }
    $date = new DateTimeImmutable($value);
    $months = [1 => 'januar', 'februar', 'marts', 'april', 'maj', 'juni', 'juli', 'august', 'september', 'oktober', 'november', 'december'];
    return $date->format('j') . '. ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(App\Core\Csrf::token()) . '">';
}
