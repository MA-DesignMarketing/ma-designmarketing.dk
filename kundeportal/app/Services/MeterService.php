<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Auth, Config};
use App\Models\{Company, CompanyModule, Meter, MeterWarning, Post, TimeEntry};
use DateTimeImmutable;
use DateTimeZone;

final class MeterService
{
    private \Closure $notify;

    public function __construct(?callable $notify = null)
    {
        $this->notify = $notify === null
            ? \Closure::fromCallable([new NotificationService(), 'meterWarning'])
            : \Closure::fromCallable($notify);
    }

    public function period(array $meter, ?DateTimeImmutable $at = null): array
    {
        if ($meter['period'] === 'until_used') {
            return ['key' => 'until_used', 'local_start' => null, 'local_end' => null, 'utc_start' => null, 'utc_end' => null, 'label' => 'Hele klippekortet'];
        }
        $zone = new DateTimeZone((string) Config::get('timezone', 'Europe/Copenhagen'));
        $at = ($at ?? new DateTimeImmutable('now'))->setTimezone($zone);
        $start = new DateTimeImmutable($at->format('Y-m-01') . ' 00:00:00', $zone);
        $end = $start->modify('+1 month');
        $utc = new DateTimeZone('UTC');
        return [
            'key' => $start->format('Y-m'), 'label' => danish_month($start->format('Y-m-d')),
            'local_start' => $start->format('Y-m-d'), 'local_end' => $end->format('Y-m-d'),
            'utc_start' => $start->setTimezone($utc)->format('Y-m-d H:i:s'),
            'utc_end' => $end->setTimezone($utc)->format('Y-m-d H:i:s'),
        ];
    }

    public function summarize(array $meter, ?DateTimeImmutable $at = null, bool $includeEntries = false): array
    {
        $period = $this->period($meter, $at);
        $companyId = (int) $meter['company_id'];
        $used = match ($meter['source']) {
            'manual' => $this->hundredths((new TimeEntry())->total((int) $meter['id'], $companyId, $period['local_start'], $period['local_end'])),
            'posts', 'stories' => (new Post())->publishedCount($companyId, $meter['source'] === 'stories', $period['utc_start'], $period['utc_end']) * 100,
            default => throw new \InvalidArgumentException('Ukendt forbrugskilde.'),
        };
        $quantity = $this->hundredths((string) $meter['quantity']);
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Målerens mængde skal være positiv.');
        }
        $percent = round($used / $quantity * 100, 1);
        return [
            'meter' => $meter, 'period' => $period, 'used' => $used / 100,
            'quantity' => $quantity / 100, 'remaining' => max(0, $quantity - $used) / 100,
            'overage' => max(0, $used - $quantity) / 100, 'percent' => $percent,
            'bar_percent' => min(100, max(0, $percent)),
            'warning' => $used * 100 >= $quantity * (int) $meter['warn_percent'],
            'entries' => $includeEntries && $meter['source'] === 'manual'
                ? (new TimeEntry())->forMeter((int) $meter['id'], $companyId, $period['local_start'], $period['local_end']) : [],
        ];
    }

    public function forCompany(int $companyId, bool $history = false, ?DateTimeImmutable $at = null): array
    {
        $at ??= new DateTimeImmutable('now');
        $result = [];
        foreach ((new Meter())->forCompany($companyId) as $meter) {
            $summary = $this->summarize($meter, $at, $history);
            $summary['history'] = [];
            if ($history && $meter['period'] === 'monthly') {
                $zone = new DateTimeZone((string) Config::get('timezone', 'Europe/Copenhagen'));
                $start = new DateTimeImmutable($summary['period']['local_start'] . ' 00:00:00', $zone);
                for ($i = 1; $i <= 3; $i++) {
                    $summary['history'][] = $this->summarize($meter, $start->modify('-' . $i . ' months'), true);
                }
            }
            $result[] = $summary;
        }
        return $result;
    }

    public function checkCompany(int $companyId, ?DateTimeImmutable $at = null): int
    {
        // Preview må heller ikke give indirekte skrivning, mails eller læsekvitteringer ved GET.
        if (Auth::isPreviewing()) {
            return 0;
        }
        $company = (new Company())->find($companyId);
        if (!$company || !$company['active'] || !in_array('agreement', (new CompanyModule())->enabled($companyId), true)) {
            return 0;
        }
        $at ??= new DateTimeImmutable('now');
        $completed = 0;
        foreach ((new Meter())->forCompany($companyId) as $meter) {
            if (!$this->summarize($meter, $at)['warning']) {
                continue;
            }
            $warnings = new MeterWarning();
            if (!$warnings->lock((int) $meter['id'])) {
                continue;
            }
            try {
                $completed += $this->warnLocked($company, (int) $meter['id'], $at, $warnings);
            } finally {
                $warnings->unlock((int) $meter['id']);
            }
        }
        return $completed;
    }

    public function warningDashboard(): array
    {
        $warnings = [];
        foreach ((new \App\Models\Company())->all() as $company) {
            if (!$company['active'] || !in_array('agreement', (new \App\Models\CompanyModule())->enabled((int)$company['id']), true)) { continue; }
            foreach ($this->forCompany((int)$company['id']) as $summary) {
                if ($summary['warning']) { $warnings[] = $summary + ['company_name' => $company['name'], 'company_id' => (int)$company['id']]; }
            }
        }
        return $warnings;
    }

    public function checkAll(): int
    {
        if (Auth::isPreviewing()) {
            return 0;
        }
        $count = 0;
        foreach ((new Meter())->warningCompanyIds() as $companyId) {
            $count += $this->checkCompany((int) $companyId);
        }
        return $count;
    }

    private function warnLocked(array $company, int $meterId, DateTimeImmutable $at, MeterWarning $warnings): int
    {
        $meters = new Meter();
        $meter = $meters->findForCompany($meterId, (int) $company['id']);
        if (!$meter || !$meter['active']) {
            return 0;
        }
        $summary = $this->summarize($meter, $at);
        if (!$summary['warning']) {
            return 0;
        }
        $now = $at->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $period = $summary['period'];
        if ($meter['warned_at'] !== null && ($period['utc_start'] === null || ($meter['warned_at'] >= $period['utc_start'] && $meter['warned_at'] < $period['utc_end']))) {
            return 0;
        }
        $row = $warnings->getOrCreate($meterId, (int) $company['id'], $period['key']);
        if ($row['client_sent_at'] !== null && $row['admin_sent_at'] !== null) {
            $meters->markWarned($meterId, (int) $company['id'], $now);
            return 0;
        }
        // Kun fejlede modtagere forsøges igen, tidligst efter et kvarter.
        if ($row['last_attempt_at'] !== null && strtotime($now . ' UTC') - strtotime($row['last_attempt_at'] . ' UTC') < 900) {
            return 0;
        }
        $warnings->attempted((int) $row['id'], $now);
        foreach (['client', 'admin'] as $role) {
            if ($row[$role . '_sent_at'] !== null) {
                continue;
            }
            try {
                $sent = ($this->notify)($company, $meter, $summary, $role);
            } catch (\Throwable $error) {
                error_log('Forbrugsadvarsel fejlede for måler ' . $meterId . ' (' . get_class($error) . ').');
                $sent = false;
            }
            if ($sent) {
                $warnings->delivered((int) $row['id'], $role, $now);
                $row[$role . '_sent_at'] = $now;
            }
        }
        if ($row['client_sent_at'] !== null && $row['admin_sent_at'] !== null) {
            $meters->markWarned($meterId, (int) $company['id'], $now);
            return 1;
        }
        return 0;
    }

    private function hundredths(string $value): int
    {
        if (!preg_match('/^([0-9]+)(?:\.([0-9]{1,2}))?$/D', $value, $parts)) {
            throw new \InvalidArgumentException('Ugyldigt decimaltal.');
        }
        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }
}
