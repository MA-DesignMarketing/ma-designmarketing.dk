<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Request;
final class PostOverlay
{
    public static function active(Request $request): bool
    {
        return $request->method()==='POST'?$request->input('overlay')==='1':$request->query('overlay')==='1';
    }
    public static function suffix(Request $request,string $event=''): string
    {
        return self::active($request)?'?overlay=1'.($event!==''?'&event='.$event:''):'';
    }
    public static function day(string $value): string
    {
        if($value===''){return '';}
        if(!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$value)){throw new \DomainException('Vælg en gyldig dato.');}
        $day=\DateTimeImmutable::createFromFormat('!Y-m-d',$value);
        if(!$day||$day->format('Y-m-d')!==$value){throw new \DomainException('Vælg en gyldig dato.');}
        ContentPeriod::month(substr($value,0,7));return $value;
    }
}
