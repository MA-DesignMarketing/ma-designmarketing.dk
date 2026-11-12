<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\{Company, User};

final class Auth
{
    private static ?array $user = null;

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        $user = (new User())->find((int) $_SESSION['user_id']);
        if (!$user || !self::canLogin($user) || (int) $user['session_version'] !== (int) ($_SESSION['session_version'] ?? -1)) {
            Session::clear();
            return null;
        }
        return self::$user = $user;
    }

    public static function canLogin(array $user): bool
    {
        return (bool) $user['active'] && (($user['role'] === 'admin' && $user['company_id'] === null)
            || ($user['role'] === 'client' && $user['company_id'] !== null && (bool) $user['company_active']));
    }

    public static function login(array $user): void
    {
        Session::clear();
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['session_version'] = (int) $user['session_version'];
        $_SESSION['last_activity'] = time();
        self::$user = $user;
    }

    public static function companyId(): int
    {
        $user = self::user();
        if (self::isPreviewing()) {
            $company = self::previewCompany();
            if (!$company || !$company['active']) {
                Response::error(404);
            }
            return (int) $company['id'];
        }
        if (!$user || $user['role'] !== 'client' || !$user['company_id']) {
            Response::error(403);
        }
        return (int) $user['company_id'];
    }

    public static function isPreviewing(): bool
    {
        return (self::user()['role'] ?? '') === 'admin' && isset($_SESSION['preview_company_id']);
    }

    public static function previewCompany(): ?array
    {
        return self::isPreviewing() ? (new Company())->forClient((int) $_SESSION['preview_company_id']) : null;
    }

    public static function clientUser(): array
    {
        if (!self::isPreviewing()) {
            return self::user() ?? [];
        }
        $companyId = self::companyId();
        foreach ((new User())->forCompany($companyId) as $user) {
            if ($user['active']) {
                return $user;
            }
        }
        $company = self::previewCompany();
        return ['name' => $company['name'], 'email' => $company['contact_email'], 'company_id' => $companyId];
    }
}
