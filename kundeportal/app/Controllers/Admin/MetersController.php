<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{FormState, Request, Response, Session};
use App\Models\Meter;
use App\Services\{AgreementValidation, MeterService};

final class MetersController extends AdminController
{
    public function index(Request $request, string $id): void
    {
        $company = $this->company($id);
        $service = new MeterService();
        $service->checkCompany((int) $company['id']);
        $summaries = [];
        foreach ((new Meter())->forCompany((int) $company['id'], false) as $meter) {
            $summaries[] = $service->summarize($meter);
        }
        $this->render('companies/meters', ['title' => 'Målere · ' . $company['name'], 'company' => $company, 'tab' => 'meters', 'summaries' => $summaries]);
    }

    public function create(Request $request, string $id): void
    {
        $company = $this->company($id);
        $this->form($company, null);
    }

    public function edit(Request $request, string $id, string $meterId): void
    {
        $company = $this->company($id);
        $this->form($company, $this->meter($meterId, (int) $company['id']));
    }

    public function store(Request $request, string $id): void
    {
        $this->save($request, $this->company($id), null);
    }

    public function update(Request $request, string $id, string $meterId): void
    {
        $company = $this->company($id);
        $this->save($request, $company, $this->meter($meterId, (int) $company['id']));
    }

    private function form(array $company, ?array $meter): void
    {
        $defaults = $meter ?? ['name' => '', 'unit' => 'timer', 'quantity' => '', 'period' => 'until_used', 'rate' => '', 'source' => 'manual', 'warn_percent' => '80', 'sort_order' => '0', 'active' => 1];
        $state = FormState::pull('meter:' . $company['id'] . ':' . ($meter['id'] ?? 'new'), $defaults);
        $this->render('companies/meter-form', $state + ['title' => $meter ? 'Redigér måler' : 'Opret måler', 'company' => $company, 'tab' => 'meters', 'meter' => $meter]);
    }

    private function save(Request $request, array $company, ?array $meter): void
    {
        [$values, $errors] = AgreementValidation::meter($request);
        $base = '/admin/kunder/' . $company['id'] . '/maalere';
        if ($errors) {
            FormState::save('meter:' . $company['id'] . ':' . ($meter['id'] ?? 'new'), $values, $errors);
            Response::redirect($base . '/' . ($meter['id'] ?? 'ny'));
        }
        (new Meter())->save((int) $company['id'], $values, isset($meter['id']) ? (int) $meter['id'] : null);
        (new MeterService())->checkCompany((int) $company['id']);
        Session::flash('Måleren er gemt. Forbruget beregnes ud fra de valgte indstillinger.');
        Response::redirect($base);
    }

    private function meter(string $id, int $companyId): array
    {
        $meter = ctype_digit($id) && strlen($id) <= 18 ? (new Meter())->findForCompany((int) $id, $companyId) : null;
        if (!$meter) {
            Response::error(404);
        }
        return $meter;
    }
}
