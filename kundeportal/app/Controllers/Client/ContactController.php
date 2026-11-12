<?php
declare(strict_types=1);
namespace App\Controllers\Client;
use App\Core\{Auth,FormState,Request,Response,Session,View};
use App\Middleware\RequireModule;
use App\Models\{CompanyModule,CompanyResource,Message};
use App\Services\MessageService;
final class ContactController
{
    public function show(Request $request): void
    {
        (new RequireModule('contact'))->handle($request);
        $id=Auth::companyId();$before=$request->query('before');
        if($before!==''&&(!ctype_digit($before)||strlen($before)>18||(int)$before<1)){Response::error(404);}
        $model=new Message();$page=$model->page($id,$before===''?null:(int)$before);
        if(!Auth::isPreviewing()){$model->markRead($id,'client',array_column($page['messages'],'id'));}
        $state=FormState::pull('message:'.$id,['body'=>'','request_key'=>bin2hex(random_bytes(32))]);
        View::render('client/contact',$state+$page+['title'=>'Kontakt mig','user'=>Auth::clientUser(),'company'=>(new CompanyResource())->findOwned('companies',$id),'modules'=>(new CompanyModule())->enabled($id),'threadUrl'=>'/kontakt','postUrl'=>'/kontakt','canSend'=>!Auth::isPreviewing(),'historical'=>$before!==''],'client');
    }

    public function send(Request $request): void
    {
        (new RequireModule('contact'))->handle($request);$id=Auth::companyId();
        $values=['body'=>$request->input('body'),'request_key'=>$request->input('request_key')];
        try{
            $message=(new MessageService())->send($id,$values['body'],$values['request_key'],$request->uploads('attachment'));
            Session::flash('Din besked er sendt.');
            Response::redirect('/kontakt#besked-'.$message);
        }catch(\DomainException $error){FormState::save('message:'.$id,$values,[$error->getMessage()]);}
        Response::redirect('/kontakt');
    }
}
