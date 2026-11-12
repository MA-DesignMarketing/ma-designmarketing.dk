<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\{Auth, FormState, Request, Response, Session, View};
use App\Middleware\RequireModule;
use App\Models\{CompanyModule, CompanyResource};
use App\Services\{ApprovalService, ContentPeriod, ContentView, PostOverlay};

final class ContentPlanController
{
    private function data(Request $request): array
    {
        (new RequireModule('content_plan'))->handle($request);
        return ['title' => 'Din contentplan', 'user' => Auth::clientUser(), 'company' => (new CompanyResource())->findOwned('companies', Auth::companyId()), 'modules' => (new CompanyModule())->enabled(Auth::companyId()), 'adminView' => false, 'basePath' => '/contentplan'];
    }

    public function index(Request $request): void
    {
        $data = $this->data($request);
        try {
            $period = ContentPeriod::month($request->query('maaned', date('Y-m')));
        } catch (\DomainException $e) {
            Session::flash($e->getMessage(), 'error');
            Response::redirect('/contentplan');
        }
        $mode = $request->query('visning', 'grid');
        if (!in_array($mode, ['grid', 'kalender'], true)) {
            $mode = 'grid';
        }
        View::render('client/content-plan', $data + ContentView::plan(Auth::companyId(), $period) + ['postOverlay'=>true,'mode' => $mode, 'approvalFilter' => $request->query('filter') === 'godkendelse'], 'client');
    }

    public function show(Request $request, string $id): void
    {
        $data = $this->data($request);
        $post = $this->post($id);
        $state = FormState::pull('post-comment:' . $post['id'], ['body' => '']);
        View::render('client/post', $data + ContentView::detail($post) + $state + ['overlayFrame'=>PostOverlay::active($request),'overlayEvent'=>$request->query('event')], PostOverlay::active($request)?'modal':'client');
    }

    public function decision(Request $request, string $id): void
    {
        $this->data($request);
        $post = $this->post($id);
        try {
            $version = $request->input('version');
            if (!ctype_digit($version) || strlen($version)>10) {
                throw new \DomainException('Genindlæs opslaget, og prøv igen.');
            }
            (new ApprovalService())->decide(Auth::companyId(), (int)$post['id'], (int)$version, $request->input('action'), $request->input('body'));
            Session::flash($request->input('action') === 'approve'?'Tak, opslaget er godkendt.':'Tak, dit ønske om ændring er sendt til Emma.');
        } catch (\DomainException $e) {
            FormState::save('post-comment:' . $post['id'], ['body' => $request->input('body')], ['body' => $e->getMessage()]);
        }
        Response::redirect('/contentplan/opslag/' . $post['id'].PostOverlay::suffix($request,'updated'));
    }

    public function comment(Request $request, string $id): void
    {
        $this->data($request);
        $post = $this->post($id);
        try {
            (new ApprovalService())->comment(Auth::companyId(), (int)$post['id'], $request->input('body'));
            Session::flash('Din kommentar er gemt.');
        } catch (\DomainException $e) {
            FormState::save('post-comment:' . $post['id'], ['body' => $request->input('body')], ['body' => $e->getMessage()]);
        }
        Response::redirect('/contentplan/opslag/' . $post['id'].PostOverlay::suffix($request,'updated'));
    }

    private function post(string $id): array
    {
        if (!ctype_digit($id) || strlen($id)>18) {
            Response::error(404);
        }
        return (new CompanyResource())->findOwned('posts', (int)$id);
    }
}
