<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Request;

final class AgreementValidation
{
    public static function agreement(Request $request): array
    {
        $values = [];
        foreach (['title','description','task_overview','terms_text','latest_invoice_url','latest_invoice_label'] as $key) {
            $values[$key] = trim($request->input($key));
        }
        $errors = [];
        if ($values['title'] === '' || !self::length($values['title'], 180)) {
            $errors['title'] = 'Skriv en titel på højst 180 tegn.';
        }
        foreach (['description','task_overview','terms_text'] as $key) {
            if (strlen($values[$key]) > 65535 || !preg_match('//u', $values[$key])) {
                $errors[$key] = 'En af teksterne er for lang eller indeholder ugyldige tegn. Brug højst 65.535 bytes pr. felt.';
            }
        }
        if (!self::length($values['latest_invoice_label'], 180)) {
            $errors['latest_invoice_label'] = 'Fakturalinkets tekst må højst være 180 tegn.';
        }
        $url = $values['latest_invoice_url'];
        if ($url !== '' && (!self::invoiceUrl($url))) {
            $errors['latest_invoice_url'] = 'Brug en fuld http- eller https-adresse til fakturaen, eller lad feltet stå tomt.';
        }
        return [$values, $errors];
    }

    public static function invoiceUrl(string $url): bool
    {
        $parts = parse_url($url);
        return strlen($url) <= 2048 && filter_var($url, FILTER_VALIDATE_URL) !== false
            && is_array($parts) && in_array($parts['scheme'] ?? '', ['http','https'], true)
            && !isset($parts['user']) && !isset($parts['pass']);
    }

    public static function meter(Request $request): array
    {
        $values = [];
        foreach (['name','unit','quantity','period','rate','source','warn_percent','sort_order'] as $key) {
            $values[$key] = trim($request->input($key));
        }
        $values['active'] = (int) ($request->input('active') === '1');
        $values['quantity'] = str_replace(',', '.', $values['quantity']);
        $values['rate'] = str_replace(',', '.', $values['rate']);
        $errors = [];
        foreach (['name' => 180, 'unit' => 50] as $key => $max) {
            if ($values[$key] === '' || !self::length($values[$key], $max)) {
                $errors[$key] = 'Skriv navn og enhed inden for felternes længdegrænser.';
            }
        }
        if (!self::decimal($values['quantity']) || (float) $values['quantity'] <= 0) {
            $errors['quantity'] = 'Skriv en positiv aftalt mængde med højst to decimaler.';
        }
        if ($values['rate'] !== '' && !self::decimal($values['rate'])) {
            $errors['rate'] = 'Skriv en positiv sats eller 0 med højst to decimaler. Feltet kan være tomt.';
        }
        if (!in_array($values['period'], ['monthly','until_used'], true) || !in_array($values['source'], ['manual','posts','stories'], true)) {
            $errors['source'] = 'Vælg periode og kilde fra listen.';
        }
        if (!ctype_digit($values['warn_percent']) || strlen($values['warn_percent']) > 3 || (int) $values['warn_percent'] < 1 || (int) $values['warn_percent'] > 100) {
            $errors['warn_percent'] = 'Vælg en advarselsgrænse mellem 1 og 100 procent.';
        }
        if (!preg_match('/^-?[0-9]{1,9}$/D', $values['sort_order'])) {
            $errors['sort_order'] = 'Skriv et helt tal som rækkefølge (højst 9 cifre).';
        }
        return [$values, $errors];
    }

    public static function timeEntry(Request $request): array
    {
        $values = [];
        foreach (['meter_id','entry_date','description','amount'] as $key) {
            $values[$key] = trim($request->input($key));
        }
        $values['amount'] = str_replace(',', '.', $values['amount']);
        $errors = [];
        if (!ctype_digit($values['meter_id']) || strlen($values['meter_id']) > 18 || (int) $values['meter_id'] < 1) {
            $errors['meter_id'] = 'Vælg en måler hos denne kunde.';
        }
        $date = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $values['entry_date']) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $values['entry_date']) : false;
        if (!$date || $date->format('Y-m-d') !== $values['entry_date'] || (int) $date->format('Y') < 1000) {
            $errors['entry_date'] = 'Vælg en gyldig dato.';
        }
        if ($values['description'] === '' || strlen($values['description']) > 65535 || !preg_match('//u', $values['description'])) {
            $errors['description'] = 'Skriv en opgavebeskrivelse på højst 65.535 bytes.';
        }
        if (!self::decimal($values['amount']) || (float) $values['amount'] <= 0) {
            $errors['amount'] = 'Skriv et positivt forbrug med højst to decimaler, fx 1,5.';
        }
        return [$values, $errors];
    }

    private static function decimal(string $value): bool
    {
        return preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D', $value) === 1;
    }

    private static function length(string $value, int $max): bool
    {
        $length = preg_match_all('/./us', $value);
        return $length !== false && $length <= $max;
    }
}
