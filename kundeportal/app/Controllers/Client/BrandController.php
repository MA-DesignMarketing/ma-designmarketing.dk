<?php
declare(strict_types=1);
namespace App\Controllers\Client;
use App\Core\{Auth,Request,View};
use App\Middleware\RequireModule;
use App\Models\{CompanyModule,CompanyResource};
use App\Services\BrandBook;
final class BrandController
{
    public function show(Request $request): void
    {
        (new RequireModule('brand'))->handle($request);$id=Auth::companyId();
        View::render('client/brand',BrandBook::data($id)+['title'=>'Dit brand','brandPage'=>true,'user'=>Auth::clientUser(),'company'=>(new CompanyResource())->findOwned('companies',$id),'modules'=>(new CompanyModule())->enabled($id)],'client');
    }
}
