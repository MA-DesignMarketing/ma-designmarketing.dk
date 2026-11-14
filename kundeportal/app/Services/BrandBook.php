<?php
declare(strict_types=1);
namespace App\Services;
use App\Models\{BrandBookItem,BrandProfile,Persona,Pillar,HashtagSet};
final class BrandBook
{
    public const GROUPS=['colors'=>'Farver','fonts'=>'Skrifttyper','moodboard'=>'Moodboard','competitors'=>'Konkurrenter','personas'=>'Personas','pillars'=>'Content Pillars','hashtag_sets'=>'Hashtags','materials'=>'Brandmaterialer'];
    public const AUDIENCE=[
        'Demografi'=>['age'=>'Alder','gender'=>'Køn'],
        'Geografi'=>['lives'=>'Bor','works'=>'Arbejder'],
        'Psykografi'=>['values'=>'Værdier','attitudes'=>'Holdninger','lifestyle'=>'Livsstil','dreams'=>'Drømme','personality'=>'Personlighed'],
        'Adfærd'=>['buying_habits'=>'Købsvaner','brand_loyalty'=>'Brandloyalitet','usage_patterns'=>'Brugsmønstre','channels'=>'Foretrukne digitale kanaler'],
    ];
    public const PROFILE_SECTIONS=[
        'visual'=>['visual_intro'=>'Visuel stil','brand_analysis'=>'Brandanalyse','tone_of_voice'=>'Tone of Voice','dos'=>'Gør (ét punkt pr. linje)','donts'=>'Gør ikke (ét punkt pr. linje)'],
        'competition'=>['competitor_analysis'=>'Overordnet konkurrentanalyse'],
        'audience'=>['target_audience'=>'Overordnet målgruppe'],
    ];
    public static function model(string $kind): \App\Models\BrandItem
    {
        return match($kind){'personas'=>new Persona(),'pillars'=>new Pillar(),'hashtag_sets'=>new HashtagSet(),default=>new BrandBookItem($kind)};
    }
    public static function data(int $companyId): array
    {
        $groups=[];foreach(self::GROUPS as $kind=>$label){$groups[$kind]=self::model($kind)->forCompany($companyId);}
        return ['profile'=>(new BrandProfile())->forCompany($companyId)??['version'=>0],'groups'=>$groups];
    }
    public static function details(?string $json): array { $data=json_decode($json??'',true);return is_array($data)?$data:[]; }
    public static function audienceKeys(): array {return array_merge(...array_values(array_map('array_keys',self::AUDIENCE)));}
    public static function hex(string $hex): string
    {
        $hex=strtoupper(trim($hex));if(preg_match('/^#([A-F0-9])([A-F0-9])([A-F0-9])$/D',$hex,$m)){$hex='#'.$m[1].$m[1].$m[2].$m[2].$m[3].$m[3];}
        if(!preg_match('/^#[A-F0-9]{6}$/D',$hex)){throw new \DomainException('Farven skal være en HEX-kode som #FEA77A.');}return $hex;
    }
    public static function link(string $value): string
    {
        $value=trim($value);if($value!==''&&(!filter_var($value,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($value,PHP_URL_SCHEME)),['http','https'],true)||preg_match('/[\x00-\x20\x7F]/',$value))){throw new \DomainException('Linket skal være en gyldig http- eller https-adresse.');}return $value;
    }
    public static function text(mixed $value,int $max=65535): string
    {
        if(!is_string($value)||strlen($value)>$max||!preg_match('//u',$value)||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$value)){throw new \DomainException('Et tekstfelt er ugyldigt eller for langt.');}return trim($value);
    }
}
