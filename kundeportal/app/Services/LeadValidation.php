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
        $service=$input['service']??'social-media';
        if(!is_string($service)||!isset(InquiryPricing::SERVICES[$service])){$errors['service']='Vælg en gyldig service.';$service='social-media';}
        $choices=$input['details']??($service==='social-media'?array_intersect_key($input,array_flip(['posts_per_month','stories_per_month','content_option'])):[]);
        if(!is_array($choices)||array_is_list($choices)){$errors['details']='Vælg gyldige serviceoplysninger.';$choices=[];}
        try{$data=array_replace($data,InquiryPricing::estimate($service,$choices));}
        catch(\DomainException $error){$errors['details']=$error->getMessage();}
        if(($input['consent']??null)!==true){$errors['consent']='Samtykke er påkrævet.';}
        // Registreringen hos portalen er det autoritative tidspunkt for samtykket.
        $data['consent_at']=gmdate('Y-m-d H:i:s');
        $data['source']=$input['source']??null;
        if(!in_array($data['source'],['social-media-management','prisberegner'],true)){$errors['source']='Ugyldig kilde.';}
        $data['source_request_id']=$input['request_id']??null;
        if(!is_string($data['source_request_id'])||!preg_match('/^[a-f0-9]{64}$/D',$data['source_request_id'])){$errors['request_id']='Ugyldigt indsendelses-id.';}
        return [$data,$errors];
    }
}
