<?php
declare(strict_types=1);

namespace App\Core;

final class FormState
{
    public static function save(string $key, array $values, array $errors): void
    {
        $_SESSION['forms'][$key] = ['values' => $values, 'errors' => $errors];
    }

    public static function pull(string $key, array $defaults): array
    {
        $state = $_SESSION['forms'][$key] ?? ['values' => $defaults, 'errors' => []];
        unset($_SESSION['forms'][$key]);
        return $state;
    }
}
