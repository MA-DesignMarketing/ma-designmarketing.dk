<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Agreement
{
    public function forCompany(int $companyId): ?array
    {
        $query = Database::connection()->prepare('SELECT * FROM agreements WHERE company_id = :company_id');
        $query->execute(['company_id' => $companyId]);
        return $query->fetch() ?: null;
    }

    public function save(int $companyId, array $values): void
    {
        $query = Database::connection()->prepare('INSERT INTO agreements (company_id, title, description, task_overview, terms_text, latest_invoice_url, latest_invoice_label) VALUES (:company_id, :title, :description, :task_overview, :terms_text, :latest_invoice_url, :latest_invoice_label) ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description), task_overview = VALUES(task_overview), terms_text = VALUES(terms_text), latest_invoice_url = VALUES(latest_invoice_url), latest_invoice_label = VALUES(latest_invoice_label)');
        $query->execute(['company_id' => $companyId, 'title' => $values['title'], 'description' => $values['description'], 'task_overview' => $values['task_overview'], 'terms_text' => $values['terms_text'], 'latest_invoice_url' => $values['latest_invoice_url'] ?: null, 'latest_invoice_label' => $values['latest_invoice_label'] ?: null]);
    }
}
