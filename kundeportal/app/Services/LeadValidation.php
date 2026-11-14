<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Config;
use App\Models\Lead;
final class LeadValidation
{
    public static function input(array $input): array
    {
        $data=[];$errors=[];
        foreach(['company_name'=>180,'contact_name'=>180,'email'=>254,'phone'=>50,'profile'=>500,'message'=>5000] as $key=>$limit){
            $value=$input[$key]??'';
            if(!is_string($value)||preg_match('//u',$value)!==1){$errors[$key]='Skriv en gyldig tekst.';$value='';}
            if($key!=='message'&&preg_match('/[\x00-\x1F\x7F\x{0085}\x{2028}\x{2029}]/u',$value)){$errors[$key]='Feltet skal stå på én linje.';}
            if($key==='message'&&preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$value)){$errors[$key]='Beskeden indeholder ugyldige tegn.';}
            $value=trim(str_replace(["\r\n","\r"],"\n",$value));
            if(preg_match_all('/./us',$value)>$limit){$errors[$key]='Feltet er for langt.';}$data[$key]=$value;
        }
        foreach(['company_name','contact_name'] as $key){if($data[$key]===''){$errors[$key]='Feltet skal udfyldes.';}}
        $data['email']=strtolower($data['email']);
        if(!filter_var($data['email'],FILTER_VALIDATE_EMAIL)){$errors['email']='Skriv en gyldig mailadresse.';}
        foreach(['posts_per_month'=>100,'stories_per_month'=>365] as $key=>$max){
            $value=$input[$key]??null;
            if(!is_int($value)||$value<0||$value>$max){$errors[$key]='Vælg et helt antal inden for grænsen.';$value=0;}$data[$key]=$value;
        }
        if($data['posts_per_month']+$data['stories_per_month']===0){$errors['posts_per_month']='Vælg mindst ét opslag eller én story.';}
        $data['content_option']=is_string($input['content_option']??null)?$input['content_option']:'';
        if(!isset(Lead::CONTENT[$data['content_option']])){$errors['content_option']='Vælg content fra listen.';}
        if(($input['consent']??null)!==true){$errors['consent']='Samtykke er påkrævet.';}
        // Registreringen hos portalen er det autoritative tidspunkt for samtykket.
        $data['consent_at']=gmdate('Y-m-d H:i:s');
        $data['source']=$input['source']??null;
        if($data['source']!=='social-media-management'){$errors['source']='Ugyldig kilde.';}
        $data['source_request_id']=$input['request_id']??null;
        if(!is_string($data['source_request_id'])||!preg_match('/^[a-f0-9]{64}$/D',$data['source_request_id'])){$errors['request_id']='Ugyldigt indsendelses-id.';}
        $price=Config::get('lead_pricing',['post'=>325,'story'=>200,'monthly_shoot'=>3000]);
        foreach(['post','story','monthly_shoot'] as $key){if(!is_int($price[$key]??null)||$price[$key]<0||$price[$key]>100000){throw new \RuntimeException('Ugyldig prisliste.');}}
        $data['estimated_price']=$data['posts_per_month']*$price['post']+$data['stories_per_month']*$price['story']+($data['content_option']==='maanedlig'?$price['monthly_shoot']:0);
        return [$data,$errors];
    }
}
