<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Models\ShootPlan;

final class ContentValidation
{
    public static function driveUrl(string $value): bool
    {
        $parts=parse_url($value);
        return strlen($value)<=2048&&filter_var($value,FILTER_VALIDATE_URL)!==false&&strtolower($parts['scheme']??'')==='https'&&strtolower($parts['host']??'')==='drive.google.com'&&!isset($parts['user'])&&!isset($parts['pass'])&&(!isset($parts['port'])||$parts['port']===443);
    }

    public static function folder(Request $request): array
    {
        $data = [];
        foreach (['name','drive_url','version'] as $key) { $data[$key] = trim($request->input($key)); }
        $data['shared'] = (int) ($request->input('shared') === '1');
        $errors = [];
        if ($data['name'] === '' || !self::text($data['name'],180)) { $errors['name'] = 'Skriv et mappenavn på højst 180 tegn.'; }
        if (!self::driveUrl($data['drive_url'])) { $errors['drive_url'] = 'Brug en https-adresse på drive.google.com.'; }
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
