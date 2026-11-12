<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $path): never
    {
        header('Location: ' . url($path), true, 303);
        exit;
    }

    public static function error(int $status): never
    {
        http_response_code($status);
        $messages = [
            403 => 'Du har ikke adgang til denne side.',
            404 => 'Vi kunne ikke finde siden.',
            405 => 'Denne handling er ikke tilgængelig på den måde.',
            413 => 'Filerne er for store til én upload. Vælg færre eller mindre filer, og prøv igen.',
            419 => 'Formularen er udløbet. Gå tilbage, genindlæs siden, og prøv igen.',
            429 => 'Der har været for mange forsøg. Vent 15 minutter, og prøv igen.',
        ];
        View::render('error', ['status' => $status, 'message' => $messages[$status] ?? 'Der opstod en fejl.', 'title' => 'Vi kunne ikke vise siden'], 'auth');
        exit;
    }
}
