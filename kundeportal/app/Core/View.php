<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'auth'): void
    {
        if(in_array($layout,['admin','client'],true)&&!array_key_exists('menuUnread',$data)){
            $actor=Auth::user();$data['menuUnread']=0;
            if($actor){
                if($layout==='admin'&&$actor['role']==='admin'&&!Auth::isPreviewing()){$data['menuUnread']=(new \App\Models\Message())->unreadForAdmin();$data['leadNewCount']=(new \App\Models\Lead())->newCount();}
                elseif($layout==='client'&&($actor['role']==='client'||Auth::isPreviewing())){$data['menuUnread']=(new \App\Models\Message())->unreadForClient(Auth::companyId());}
            }
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_ROOT . '/app/Views/' . $template . '.php';
        $content = ob_get_clean();
        require APP_ROOT . '/app/Views/layouts/' . $layout . '.php';
    }
}
