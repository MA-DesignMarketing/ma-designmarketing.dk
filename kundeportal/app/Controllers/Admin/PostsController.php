<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\{FormState, Request, Response, Session};
use App\Models\{File, Pillar, Post, PostFile};
use App\Services\{ApprovalService, ContentPeriod, ContentView, PostValidation, PostOverlay};
final class PostsController extends AdminController {
    public function index(Request $request, string $id): void
    {
        $company = $this->company($id);
        $base = '/admin/kunder/' . $company['id'] . '/contentplan';
        try {
            $period = ContentPeriod::month($request->query('maaned', date('Y-m')));
        } catch (\DomainException $e) {
            Session::flash($e->getMessage(), 'error');
            Response::redirect($base);
        }
        $this->render('companies/content-plan', ContentView::plan((int)$company['id'], $period) + ['title' => 'Contentplan · ' . $company['name'], 'company' => $company, 'tab' => 'posts', 'adminView' => true, 'basePath' => $base, 'mode' => $request->query('visning') === 'kalender'?'kalender':'grid', 'approvalFilter' => $request->query('filter')==='godkendelse','postOverlay'=>true]);
    }

    public function choose(Request $request): void
    {
        try{$day=PostOverlay::day($request->query('date'));}catch(\DomainException){Response::error(404);}
        $postId=$request->query('post_id');$known=$request->query('known_company_id');$choices=(new \App\Models\Company())->all();
        if($postId!==''){
            $owner=$this->company($known);$this->post($postId,(int)$owner['id']);
            if($request->query('company_id')!==''&&(int)$request->query('company_id')!==(int)$owner['id']){Response::error(404);}
            Response::redirect('/admin/kunder/'.$owner['id'].'/contentplan/'.$postId.'?overlay=1');
        }
        $id=$request->query('company_id');
        if($id!==''){
            $company=$this->company($id);
            if($postId!==''&&(int)$id!==(int)$known){Response::error(404);}
            Response::redirect('/admin/kunder/'.$company['id'].'/contentplan/'.($postId!==''?$postId:'ny').'?overlay=1'.($day!==''?'&date='.rawurlencode($day):''));
        }
        $this->render('companies/post-company',['title'=>'Vælg kunde','companies'=>$choices,'day'=>$day,'postId'=>$postId,'knownCompany'=>$known,'overlayFrame'=>true,'adminEditor'=>false],'modal');
    }

    public function create(Request $request, string $id): void
    {
        $this->form($this->company($id), null, $request);
    }

    public function edit(Request $request, string $id, string $postId): void
    {
        $company = $this->company($id);
        $this->form($company, $this->post($postId, (int)$company['id']),$request);
    }

    public function store(Request $request, string $id): void
    {
        $this->save($request, $this->company($id), null);
    }

    public function update(Request $request, string $id, string $postId): void
    {
        $company = $this->company($id);
        $this->save($request, $company, $this->post($postId, (int)$company['id']));
    }

    public function comment(Request $request, string $id, string $postId): void
    {
        $company = $this->company($id);
        $post = $this->post($postId, (int)$company['id']);
        try {
            (new ApprovalService())->comment((int)$company['id'], (int)$post['id'], $request->input('body'));
            Session::flash('Din kommentar er gemt.');
        } catch (\DomainException $e) {
            Session::flash($e->getMessage(), 'error');
        }
        Response::redirect('/admin/kunder/' . $company['id'] . '/contentplan/' . $post['id'].PostOverlay::suffix($request,'updated'));
    }

    private function form(array $company, ?array $post, Request $request): void
    {
        $defaults = $post??['title' => '', 'pillar_id' => '', 'type' => 'post', 'publish_at' => null, 'caption' => '', 'hashtags' => '', 'status' => 'idea', 'grid_file_id' => '', 'version' => '0'];
        $defaults['publish_at'] = ContentPeriod::localInput($defaults['publish_at']);
        $defaults['file_ids'] = $post?array_map(static fn(array $f):int => (int)$f['id'], (new PostFile())->forPost((int)$post['id'], (int)$company['id'])):[];
        $defaults['publish_date']=substr($defaults['publish_at'],0,10);$defaults['publish_time']=substr($defaults['publish_at'],11,5);
        if(!$post&&$request->query('date')!==''){try{$defaults['publish_date']=PostOverlay::day($request->query('date'));}catch(\DomainException){Response::error(404);}}
        $overlay=PostOverlay::active($request);
        $state = FormState::pull('post-form:' . $company['id'] . ':' . ($post['id']??'new'), $defaults);
        $data = $post?ContentView::detail($post):[];
        $this->render('companies/post-form', $state + ['overlayFrame'=>$overlay,'overlayEvent'=>$request->query('event'),'adminEditor'=>true,'hashtagSets'=>(new \App\Models\HashtagSet())->forCompany((int)$company['id']),'title' => $post?'Redigér opslag':'Nyt opslag', 'company' => $company, 'tab' => 'posts', 'post' => $post, 'bank' => $this->finishedFiles($post,(int)$company['id']), 'pillars' => (new Pillar())->forCompany((int)$company['id'])] + $data,$overlay?'modal':'admin');
    }

    private function save(Request $request, array $company, ?array $post): void
    {
        [$values, $errors] = PostValidation::input($request);
        $base = '/admin/kunder/' . $company['id'] . '/contentplan';
        if (!$errors) {
            try {
                $postId = (new ApprovalService())->save((int)$company['id'], $values, $post?(int)$post['id']:null,['grid'=>$request->uploads('grid_upload'),'content'=>$request->uploads('content_uploads'),'grid_count'=>$request->input('grid_upload_count'),'content_count'=>$request->input('content_upload_count')]);
                Session::flash('Opslaget er gemt. Eventuelle mails sendes fra portalen.');
                Response::redirect($base . '/' . $postId . PostOverlay::suffix($request,'saved'));
            } catch (\DomainException $e) {
                $errors['post'] = $e->getMessage();
            }
        }
        FormState::save('post-form:' . $company['id'] . ':' . ($post['id']??'new'), $values, $errors);
        Response::redirect($base . '/' . ($post['id']??'ny').PostOverlay::suffix($request));
    }

    private function finishedFiles(?array $post,int $companyId): array
    {
        if(!$post){return [];}
        $files=(new PostFile())->forPost((int)$post['id'],$companyId);$byId=[];
        foreach($files as $file){$byId[(int)$file['id']]=$file;}
        if($post['grid_file_id']){$file=(new File())->find((int)$post['grid_file_id']);if($file&&(int)$file['company_id']===$companyId){$byId[(int)$file['id']]=$file;}}
        return array_values($byId);
    }

    private function post(string $id, int $companyId): array
    {
        $post = ctype_digit($id) && strlen($id) <= 18?(new Post())->findForCompany((int)$id, $companyId):null;
        if (!$post) {
            Response::error(404);
        }
        return $post;
    }
}
