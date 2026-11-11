<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{Auth, FormState, Request, Response, Session};
use App\Models\{Meter, TimeEntry};
use App\Services\{AgreementValidation, MeterService};

final class TimeEntriesController extends AdminController
{
    public function index(Request $request, string $id): void
    {
        $company = $this->company($id);
        (new MeterService())->checkCompany((int) $company['id']);
        $this->form($company, null);
    }

    public function edit(Request $request, string $id, string $entryId): void
    {
        $company = $this->company($id);
        $this->form($company, $this->entry($entryId, (int) $company['id']));
    }

    public function store(Request $request, string $id): void
    {
        $this->save($request, $this->company($id), null);
    }

    public function update(Request $request, string $id, string $entryId): void
    {
        $company = $this->company($id);
        $this->save($request, $company, $this->entry($entryId, (int) $company['id']));
    }

    public function delete(Request $request, string $id, string $entryId): void
    {
        $company = $this->company($id);
        $entry = $this->entry($entryId, (int) $company['id']);
        (new TimeEntry())->delete((int) $entry['id'], (int) $company['id']);
        Session::flash('Registreringen er slettet. Forbruget er opdateret.');
        Response::redirect('/admin/kunder/' . $company['id'] . '/timer');
    }

    private function form(array $company, ?array $entry): void
    {
        $meters = (new Meter())->forCompany((int) $company['id'], false);
        $manual = array_values(array_filter($meters, static fn(array $meter): bool => $meter['source'] === 'manual'));
        $defaults = $entry ?? ['meter_id' => (string) ($manual[0]['id'] ?? ''), 'entry_date' => date('Y-m-d'), 'description' => '', 'amount' => ''];
        $state = FormState::pull('entry:' . $company['id'] . ':' . ($entry['id'] ?? 'new'), $defaults);
        $logs = [];
        foreach ($meters as $meter) {
            // Bevar også adgang til rettelse af ældre logge efter et kildeskift.
            $logs[] = ['meter' => $meter, 'entries' => (new TimeEntry())->forMeter((int) $meter['id'], (int) $company['id'], null, null)];
        }
        $this->render('companies/time-entries', $state + ['title' => 'Timer · ' . $company['name'], 'company' => $company, 'tab' => 'time', 'entry' => $entry, 'manualMeters' => $manual, 'logs' => $logs]);
    }

    private function save(Request $request, array $company, ?array $entry): void
    {
        [$values, $errors] = AgreementValidation::timeEntry($request);
        if (!isset($errors['meter_id'])) {
            $meter = (new Meter())->findForCompany((int) $values['meter_id'], (int) $company['id']);
            if (!$meter || $meter['source'] !== 'manual') {
                Response::error(404);
            }
        }
        $base = '/admin/kunder/' . $company['id'] . '/timer';
        if ($errors) {
            FormState::save('entry:' . $company['id'] . ':' . ($entry['id'] ?? 'new'), $values, $errors);
            Response::redirect($base . ($entry ? '/' . $entry['id'] : ''));
        }
        (new TimeEntry())->save((int) $company['id'], $values, (int) Auth::user()['id'], isset($entry['id']) ? (int) $entry['id'] : null);
        (new MeterService())->checkCompany((int) $company['id']);
        Session::flash('Registreringen er gemt. Kundens forbrug er opdateret.');
        Response::redirect($base);
    }

    private function entry(string $id, int $companyId): array
    {
        $entry = ctype_digit($id) && strlen($id) <= 18 ? (new TimeEntry())->findForCompany((int) $id, $companyId) : null;
        if (!$entry) {
            Response::error(404);
        }
        return $entry;
    }
}
