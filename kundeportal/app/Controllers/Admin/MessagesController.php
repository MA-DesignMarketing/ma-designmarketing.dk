<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use App\Core\{FormState,Request,Response,Session};
use App\Models\{CompanyModule,Message};
use App\Services\MessageService;
final class MessagesController extends AdminController
{
    public function index(Request $request): void
    {
        $this->render('messages/index',['title'=>'Beskeder','threads'=>(new Message())->inbox()]);
    }

    public function show(Request $request,string $id): void
    {
        $company=$this->company($id);$before=$request->query('before');
        if($before!==''&&(!ctype_digit($before)||strlen($before)>18||(int)$before<1)){Response::error(404);}
        $model=new Message();$page=$model->page((int)$id,$before===''?null:(int)$before);
        $model->markRead((int)$id,'admin',array_column($page['messages'],'id'));
        $state=FormState::pull('message:'.$id,['body'=>'','request_key'=>bin2hex(random_bytes(32))]);
        $this->render('messages/thread',$state+$page+['title'=>'Beskeder · '.$company['name'],'company'=>$company,'threadUrl'=>'/admin/beskeder/'.$id,'postUrl'=>'/admin/beskeder/'.$id,'canSend'=>(bool)$company['active']&&in_array('contact',(new CompanyModule())->enabled((int)$id),true),'historical'=>$before!=='']);
    }

    public function send(Request $request,string $id): void
    {
        $this->company($id);$values=['body'=>$request->input('body'),'request_key'=>$request->input('request_key')];
        try{
            $message=(new MessageService())->send((int)$id,$values['body'],$values['request_key'],$request->uploads('attachment'));
            Session::flash('Din besked er sendt til kunden.');
            Response::redirect('/admin/beskeder/'.$id.'#besked-'.$message);
        }catch(\DomainException $error){FormState::save('message:'.$id,$values,[$error->getMessage()]);}
        Response::redirect('/admin/beskeder/'.$id);
    }
}
