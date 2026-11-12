<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Models\Post;

final class PostValidation
{
    public static function input(Request $request): array
    {
        $data = [];
        $errors = [];
        foreach (['title', 'pillar_id', 'type', 'caption', 'hashtags', 'status', 'grid_file_id', 'version'] as $key) {
            $data[$key] = trim($request->input($key));
        }
        $data['publish_at'] = $request->input('publish_at');
        $data['publish_date']=$request->input('publish_date');$data['publish_time']=$request->input('publish_time');
        if($data['publish_date']!==''||$data['publish_time']!==''){
            $data['publish_at']=$data['publish_date'].'T'.$data['publish_time'];
            if($data['publish_date']===''||$data['publish_time']===''){$errors['publish_at']='Vælg både udgivelsesdato og tidspunkt.';}
        }
        if($data['type']==='story'){$data['grid_file_id']='';}
        if ($data['title'] === '' || preg_match_all('/./us', $data['title'])>180 || !preg_match('//u', $data['title'])) {
            $errors['title'] = 'Skriv en titel på højst 180 tegn.';
        }
        foreach (['caption', 'hashtags'] as $key) {
            if (strlen($data[$key])>65535 || !preg_match('//u', $data[$key])) {
                $errors[$key] = 'Teksten er for lang eller indeholder ugyldige tegn.';
            }
        }
        if (!isset(Post::TYPES[$data['type']]) || !isset(Post::STATUSES[$data['status']])) {
            $errors['type'] = 'Vælg type og status fra listen.';
        }
        foreach (['pillar_id', 'grid_file_id'] as $key) {
            if ($data[$key] !== '' && (!ctype_digit($data[$key]) || strlen($data[$key])>18 || (int)$data[$key]<1)) {
                $errors[$key] = 'Vælg materiale og pillar fra listen.';
            }
        }
        if (!ctype_digit($data['version']) || strlen($data['version'])>10) {
            $errors['version'] = 'Genindlæs formularen, og prøv igen.';
        }
        try {
            $utc = ContentPeriod::utcInput($data['publish_at']);
        } catch (\DomainException $e) {
            $errors['publish_at'] = $e->getMessage();
            $utc = null;
        }
        if (in_array($data['status'], ['awaiting_approval', 'scheduled', 'published'], true) && $utc === null) {
            $errors['publish_at'] = 'Denne status kræver en udgivelsesdato.';
        }
        $ids = $request->inputArray('file_ids');
        $ordered = [];
        $used = [];
        if (count($ids)>1000) {
            $errors['files'] = 'Vælg højst 1.000 filer pr. opslag.';
        }
        foreach ($ids as $id) {
            if (!is_string($id) || !ctype_digit($id) || strlen($id)>18 || (int)$id<1) {
                $errors['files'] = 'Vælg færdige filer på opslaget.';
                continue;
            }
            $position = $request->input('position_' . $id);
            if (!ctype_digit($position) || strlen($position)>4 || (int)$position<1) {
                $errors['files'] = 'Giv hver valgt fil en placering fra 1 til 9.999.';
                continue;
            }
            if (isset($ordered[(int)$position]) || isset($used[(int)$id])) {
                $errors['files'] = 'Hver valgt fil skal have en unik placering.';
            }
            $ordered[(int)$position] = (int)$id;
            $used[(int)$id] = true;
        }
        ksort($ordered);
        $data['file_ids'] = array_values($ordered);
        $data['publish_utc'] = $utc;
        return [$data, $errors];
    }
}
