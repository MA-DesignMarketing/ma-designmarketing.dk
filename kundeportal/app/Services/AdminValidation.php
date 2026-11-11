<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Models\CompanyModule;

final class AdminValidation
{
    public static function companyInput(Request $request): array
    {
        return [
            'name' => trim($request->input('name')),
            'cvr' => str_replace(' ', '', trim($request->input('cvr'))),
            'contact_email' => strtolower(trim($request->input('contact_email'))),
            'active' => (int) ($request->input('active') === '1'),
            'approval_enabled' => (int) ($request->input('approval_enabled') === '1'),
            'auto_approve_hours' => trim($request->input('auto_approve_hours')),
        ];
    }

    public static function company(array $data): array
    {
        $errors = [];
        if (!self::name($data['name'])) {
            $errors['name'] = 'Skriv et virksomhedsnavn på højst 180 tegn.';
        }
        if ($data['cvr'] !== '' && !preg_match('/^[0-9]{8}$/D', $data['cvr'])) {
            $errors['cvr'] = 'Skriv CVR-nummerets 8 cifre, eller lad feltet stå tomt.';
        }
        if (!self::email($data['contact_email'])) {
            $errors['contact_email'] = 'Skriv en gyldig kontakt-e-mail.';
        }
        $hours = $data['auto_approve_hours'];
        if ($hours !== '' && (!ctype_digit($hours) || strlen($hours) > 5 || (int) $hours < 1 || (int) $hours > 65535)) {
            $errors['auto_approve_hours'] = 'Skriv et helt antal timer mellem 1 og 65.535, eller lad feltet stå tomt for at slå reglen fra.';
        }
        return $errors;
    }

    public static function userInput(Request $request): array
    {
        return [
            'name' => trim($request->input('name')),
            'email' => strtolower(trim($request->input('email'))),
            'active' => (int) ($request->input('active') === '1'),
        ];
    }

    public static function user(array $data): array
    {
        $errors = [];
        if (!self::name($data['name'])) {
            $errors['name'] = 'Skriv et navn på højst 180 tegn.';
        }
        if (!self::email($data['email'])) {
            $errors['email'] = 'Skriv en gyldig e-mail.';
        }
        return $errors;
    }

    public static function modules(array $modules): array
    {
        foreach ($modules as $module) {
            if (!is_string($module) || !isset(CompanyModule::LABELS[$module])) {
                return ['modules' => 'Vælg modulerne fra listen. Genindlæs siden, og prøv igen.'];
            }
        }
        return [];
    }

    private static function name(string $value): bool
    {
        $length = preg_match_all('/./us', $value);
        return $value !== '' && $length !== false && $length <= 180;
    }

    private static function email(string $value): bool
    {
        return strlen($value) <= 254 && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }
}
