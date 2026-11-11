<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\{Company, PasswordReset, User};

final class ClientUserService
{
    public function create(int $companyId, array $data): array
    {
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $company = (new Company())->find($companyId, true);
            if (!$company) {
                throw new \DomainException('Kunden findes ikke.');
            }
            $id = (new User())->createClient($companyId, $data);
            $user = (new User())->clientForCompany($id, $companyId);
            $token = $company['active'] && $user['active'] ? (new PasswordReset())->issue($id) : null;
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
        return ['id' => $id, 'mail_status' => $token === null ? 'inactive' : ($this->notify($user, $token) ? 'sent' : 'failed')];
    }

    public function update(int $companyId, int $userId, array $data): void
    {
        $db = Database::connection();
        $db->beginTransaction();
        try {
            if (!(new User())->clientForCompany($userId, $companyId, true)) {
                throw new \DomainException('Brugeren findes ikke hos kunden.');
            }
            (new User())->updateClient($userId, $companyId, $data);
            (new PasswordReset())->invalidate($userId);
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }

    public function invite(int $companyId, int $userId): string
    {
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $company = (new Company())->find($companyId, true);
            $user = (new User())->clientForCompany($userId, $companyId, true);
            if (!$company || !$user) {
                throw new \DomainException('Brugeren findes ikke hos kunden.');
            }
            if (!$company['active'] || !$user['active']) {
                $db->commit();
                return 'inactive';
            }
            $token = (new PasswordReset())->issue($userId);
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
        return $token === null ? 'cooldown' : ($this->notify($user, $token) ? 'sent' : 'failed');
    }

    private function notify(array $user, string $token): bool
    {
        // Først efter commit: en mailfejl må ikke rulle den oprettede bruger tilbage.
        return (new NotificationService())->access($user, $token);
    }
}
