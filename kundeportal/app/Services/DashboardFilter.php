<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Request;
final class DashboardFilter
{
    public static function isAll(Request $request,string $key): bool
    {
        $values=$request->queryArray($key);return !$values||in_array('all',$values,true);
    }

    public static function selection(Request $request,string $key,array $companies): array
    {
        $all=array_map('intval',array_column($companies,'id'));
        $values=$request->queryArray($key);
        if(!$values||in_array('all',$values,true)){return $all;}
        $ids=[];foreach($values as $value){if(!is_string($value)||!ctype_digit($value)||!in_array((int)$value,$all,true)){throw new \DomainException('Vælg kunder fra listen.');}$ids[]=(int)$value;}
        return array_values(array_unique($ids));
    }
}
