<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Models\ShootPlan;

final class ContentValidation
{
    public static function folder(Request $request): array
    {
        $data = [];
        foreach (['name','shoot_plan_id','sort_order','version'] as $key) { $data[$key] = trim($request->input($key)); }
        $data['shared'] = (int) ($request->input('shared') === '1');
        $errors = [];
        if ($data['name'] === '' || !self::text($data['name'],180)) { $errors['name'] = 'Skriv et mappenavn på højst 180 tegn.'; }
        if ($data['shoot_plan_id'] !== '' && (!ctype_digit($data['shoot_plan_id']) || strlen($data['shoot_plan_id']) > 18 || (int) $data['shoot_plan_id'] < 1)) { $errors['shoot_plan_id'] = 'Vælg en shootplan fra listen.'; }
        if (!preg_match('/^-?[0-9]{1,9}$/D',$data['sort_order'])) { $errors['sort_order'] = 'Skriv et helt tal som rækkefølge.'; }
        if (!ctype_digit($data['version']) || strlen($data['version']) > 10) { $errors['version'] = 'Genindlæs formularen, og prøv igen.'; }
        return [$data,$errors];
    }

    public static function shootPlan(Request $request): array
    {
        $data = [];
        foreach (['title','shoot_date','location','description','checklist','status','version'] as $key) { $data[$key] = trim($request->input($key)); }
        $errors = [];
        if ($data['title'] === '' || !self::text($data['title'],180)) { $errors['title'] = 'Skriv en titel på højst 180 tegn.'; }
        if (!self::text($data['location'],255)) { $errors['location'] = 'Stedet må højst være 255 tegn.'; }
        foreach (['description','checklist'] as $key) { if (strlen($data[$key]) > 65535 || !preg_match('//u',$data[$key])) { $errors[$key] = 'En af teksterne er for lang eller indeholder ugyldige tegn.'; } }
        if (!isset(ShootPlan::STATUSES[$data['status']])) { $errors['status'] = 'Vælg status fra listen.'; }
        if (!ctype_digit($data['version']) || strlen($data['version']) > 10) { $errors['version'] = 'Genindlæs formularen, og prøv igen.'; }
        try { $data['shoot_utc'] = ContentPeriod::utcInput($data['shoot_date']); } catch (\DomainException $error) { $errors['shoot_date'] = $error->getMessage(); }
        if ($data['status'] === 'shared' && empty($data['shoot_utc'])) { $errors['shoot_date'] = 'Vælg dato og tid, før du deler shootplanen.'; }
        return [$data,$errors];
    }

    private static function text(string $value, int $max): bool
    {
        $length = preg_match_all('/./us',$value);
        return $length !== false && $length <= $max;
    }
}
