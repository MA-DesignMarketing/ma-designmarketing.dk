<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{FormState, Request, Response, Session};
use App\Models\User;
use App\Services\{AdminValidation, ClientUserService};

final class UsersController extends AdminController
{
    public function index(Request $request, string $id): void
    {
        $company = $this->company($id);
        $this->render('companies/users', [
            'title' => 'Brugere · ' . $company['name'], 'company' => $company, 'tab' => 'users',
            'clients' => (new User())->forCompany((int) $company['id']),
        ]);
    }

    public function store(Request $request, string $id): void
    {
        $company = $this->company($id);
        $values = AdminValidation::userInput($request);
        $errors = AdminValidation::user($values);
        if (!$errors && (new User())->byEmail($values['email'])) {
            $errors['email'] = 'E-mailadressen bruges allerede. Vælg en anden.';
        }
        $key = 'user:new:' . $company['id'];
        if (!$errors) {
            try {
                $result = (new ClientUserService())->create((int) $company['id'], $values);
                Session::flash('Brugeren er oprettet.');
                $this->mailFeedback($result['mail_status']);
            } catch (\PDOException $error) {
                if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                    throw $error;
                }
                $errors['email'] = 'E-mailadressen bruges allerede. Vælg en anden.';
            }
        }
        if ($errors) {
            FormState::save($key, $values, $errors);
        }
        Response::redirect('/admin/kunder/' . $company['id'] . '/brugere');
    }

    public function update(Request $request, string $id, string $userId): void
    {
        $company = $this->company($id);
        $client = $this->client($userId, (int) $company['id']);
        $values = AdminValidation::userInput($request);
        $errors = AdminValidation::user($values);
        $existing = isset($errors['email']) ? null : (new User())->byEmail($values['email']);
        if ($existing && (int) $existing['id'] !== (int) $client['id']) {
            $errors['email'] = 'E-mailadressen bruges allerede. Vælg en anden.';
        }
        if (!$errors) {
            try {
                (new ClientUserService())->update((int) $company['id'], (int) $client['id'], $values);
                Session::flash('Brugeren er opdateret. Tidligere login og adgangskodelinks er afsluttet. Du kan sende et nyt link nedenfor.');
            } catch (\PDOException $error) {
                if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                    throw $error;
                }
                $errors['email'] = 'E-mailadressen bruges allerede. Vælg en anden.';
            }
        }
        if ($errors) {
            FormState::save('user:' . $client['id'], $values, $errors);
        }
        Response::redirect('/admin/kunder/' . $company['id'] . '/brugere');
    }

    public function invite(Request $request, string $id, string $userId): void
    {
        $company = $this->company($id);
        $client = $this->client($userId, (int) $company['id']);
        $status = (new ClientUserService())->invite((int) $company['id'], (int) $client['id']);
        $this->mailFeedback($status);
        Response::redirect('/admin/kunder/' . $company['id'] . '/brugere');
    }

    private function client(string $id, int $companyId): array
    {
        $client = ctype_digit($id) && strlen($id) <= 18 ? (new User())->clientForCompany((int) $id, $companyId) : null;
        if (!$client) {
            Response::error(404);
        }
        return $client;
    }

    private function mailFeedback(string $status): void
    {
        $messages = [
            'sent' => 'Mailen med adgangskodelinket er afleveret til mailserveren. Linket gælder i én time.',
            'failed' => 'Mailen kunne ikke sendes. Brugeren er gemt. Tjek mailopsætningen, og prøv igen om 15 minutter.',
            'inactive' => 'Der er ikke sendt en mail, fordi kunden eller brugeren er inaktiv. Aktivér begge for at sende et link.',
            'cooldown' => 'Der er allerede oprettet et link inden for de seneste 15 minutter. Vent lidt, før du sender et nyt.',
        ];
        Session::flash($messages[$status], in_array($status, ['failed', 'inactive'], true) ? 'error' : 'info');
    }
}
