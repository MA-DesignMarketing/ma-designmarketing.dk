<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Auth, Config, Database};
use App\Models\{Comment, Company, CompanyModule, File, Pillar, Post, PostFile, PostNotification};
use DateTimeImmutable;
use DateTimeZone;

final class ApprovalService
{
    private \Closure $notify;
    public function __construct(?callable $notify = null)
    {
        $this->notify = $notify === null?\Closure::fromCallable([new NotificationService(), 'postEvent']):\Closure::fromCallable($notify);
    }

    private function clientAllowed(array $company): void
    {
        if (!$company['active'] || !in_array('content_plan', (new CompanyModule())->enabled((int)$company['id']), true)) {
            throw new \DomainException('Contentplanen er ikke tilgængelig for kunden.');
        }
    }

    public function save(int $companyId, array $data, ?int $postId = null, array $uploads = []): int
    {
        if ((Auth::user()['role']??'') !== 'admin' || Auth::isPreviewing()) {
            throw new \DomainException('Du kan ikke ændre opslag i denne visning.');
        }
        $db = Database::connection();
        $paths=[];
        $db->beginTransaction();
        try {
            $company = (new Company())->find($companyId, true);
            if (!$company) {
                throw new \DomainException('Kunden findes ikke.');
            }
            $model = new Post();
            $old = $postId === null?null:$model->findForCompany($postId, $companyId, true);
            if ($postId !== null && (!$old || (int)$old['version'] !== (int)$data['version'])) {
                throw new \DomainException('Opslaget er ændret siden du åbnede det. Genindlæs siden før du gemmer.');
            }
            $received=0;
            foreach(['grid','content'] as $field){$errors=$uploads[$field]['error']??[];if(is_array($errors)){foreach($errors as $error){if($error!==UPLOAD_ERR_NO_FILE){$received++;}}}}
            $limit=UploadService::limits()['count'];
            if($received>$limit||($received>=$limit&&($uploads['grid_count']??'')===''&&($uploads['content_count']??'')==='')){throw new \DomainException('Vælg færre filer ad gangen, så hele uploaden kommer med.');}
            $uploadService=new UploadService();
            $gridUploads=$uploadService->postFiles($companyId,$uploads['grid']??[],$paths,true,$uploads['grid_count']??'');
            $contentUploads=$uploadService->postFiles($companyId,$uploads['content']??[],$paths,false,$uploads['content_count']??'');
            if($gridUploads){$data['grid_file_id']=(string)$gridUploads[0];}
            $data['file_ids']=array_merge($data['file_ids'],$contentUploads);
            $pillar = $data['pillar_id'] === ''?null:(int)$data['pillar_id'];
            if ($pillar !== null && !in_array($pillar, array_map(static fn(array $p):int => (int)$p['id'], (new Pillar())->forCompany($companyId)), true)) {
                throw new \DomainException('Den valgte pillar er ikke tilgængelig hos kunden.');
            }
            $files = (new File())->forCompany($companyId);
            $byId = [];
            foreach ($files as $file) {
                $byId[(int)$file['id']] = $file;
            }
            $grid = $data['grid_file_id'] === ''?null:(int)$data['grid_file_id'];
            if ($grid !== null && (!isset($byId[$grid]) || !str_starts_with($byId[$grid]['mime'], 'image/'))) {
                throw new \DomainException('Vælg et grid-billede fra kundens billedfiler.');
            }
            foreach ($data['file_ids'] as $id) {
                if (!isset($byId[$id])) {
                    throw new \DomainException('En valgt fil er ikke tilgængelig hos kunden.');
                }
            }
            $values = ['title' => $data['title'], 'pillar_id' => $pillar, 'type' => $data['type'], 'publish_at' => $data['publish_utc'], 'caption' => $data['caption'], 'hashtags' => $data['hashtags'], 'status' => $data['status'], 'grid_file_id' => $grid];
            $oldFiles = $old?array_map(static fn(array $f):int => (int)$f['id'], (new PostFile())->forPost((int)$old['id'], $companyId)):[];
            $changed = $old === null || $oldFiles !== $data['file_ids'];
            foreach (['title', 'pillar_id', 'type', 'publish_at', 'caption', 'hashtags', 'grid_file_id'] as $key) {
                if ($old !== null && (string)($old[$key]??'') !== (string)($values[$key]??'')) {
                    $changed = true;
                }
            }
            if ($old !== null && !$changed && $old['status'] === $values['status']) {
                $db->commit();
                return (int)$old['id'];
            }
            if ($old && $changed && $company['approval_enabled'] && in_array($old['status'], ['approved', 'scheduled'], true) && in_array($values['status'], ['approved', 'scheduled'], true)) {
                $values['status'] = 'awaiting_approval';
            }
            if ($values['status'] === 'awaiting_approval') {
                $this->clientAllowed($company);
                if (!$company['approval_enabled'] || $values['publish_at'] === null) {
                    throw new \DomainException('Slå kundegodkendelse til, og vælg en udgivelsesdato før du sender til godkendelse.');
                }
            }
            $keep = $old && !$changed && in_array($values['status'], ['approved', 'scheduled', 'published'], true);
            $values += ['approved_by' => $keep?$old['approved_by']:null, 'approved_at' => $keep?$old['approved_at']:null, 'auto_approved' => $keep?(int)$old['auto_approved']:0];
            if ($values['status'] === 'approved' && (!$keep || $values['approved_at'] === null)) {
                $values['approved_by'] = (int)Auth::user()['id'];
                $values['approved_at'] = gmdate('Y-m-d H:i:s');
                $values['auto_approved'] = 0;
            }
            $id = $model->save($companyId, $values, $postId);
            (new PostFile())->replace($id, $companyId, $data['file_ids']);
            $post = $model->findForCompany($id, $companyId);
            if ($values['status'] === 'awaiting_approval') {
                $this->queue($post, 'awaiting_approval', $company);
            }
            $db->commit();
        } catch (\Throwable $e) {
            $safe=false;try{if($db->inTransaction()){$db->rollBack();$safe=true;}}catch(\Throwable){}
            if($safe){foreach($paths as $path){if(is_file($path)){unlink($path);}}}
            throw $e;
        }
        $this->flush($companyId);
        (new MeterService())->checkCompany($companyId);
        return $id;
    }

    public function decide(int $companyId, int $postId, int $version, string $action, string $body = ''): void
    {
        $actor = Auth::user();
        if (!$actor || $actor['role'] !== 'client' || (int)$actor['company_id'] !== $companyId || Auth::isPreviewing()) {
            throw new \DomainException('Kun kunden kan godkende i kundeportalen.');
        }
        if (!in_array($action, ['approve', 'changes'], true)) {
            throw new \DomainException('Vælg godkendelse eller ønske om ændring.');
        }
        $body = trim($body);
        if ($action === 'changes') {
            $this->validateComment($body);
        }
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $company = (new Company())->find($companyId, true);
            if (!$company) {
                throw new \DomainException('Kunden findes ikke.');
            }
            $this->clientAllowed($company);
            $post = (new Post())->findForCompany($postId, $companyId, true);
            if (!$company['approval_enabled'] || !$post || $post['status'] !== 'awaiting_approval' || (int)$post['version'] !== $version) {
                throw new \DomainException('Opslaget kan ikke længere godkendes fra denne formular. Genindlæs siden.');
            }
            if ($action === 'approve' && !$this->mediaVisible($post)) { throw new \DomainException('Materialet er endnu ikke delt. Kontakt Emma før du godkender.'); }
            if ($action === 'changes') {
                (new Comment())->createPost($postId, $companyId, (int)$actor['id'], $body);
            }
            (new Post())->status($postId, $companyId, $action === 'approve'?'approved':'changes_requested', (int)$actor['id'], false, gmdate('Y-m-d H:i:s'));
            $this->queue((new Post())->findForCompany($postId, $companyId), $action === 'approve'?'approved':'changes_requested', $company);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        $this->flush($companyId);
    }

    public function comment(int $companyId, int $postId, string $body): void
    {
        $actor = Auth::user();
        if (!$actor || Auth::isPreviewing() || ($actor['role'] !== 'admin' && (int)$actor['company_id'] !== $companyId)) {
            throw new \DomainException('Du kan ikke kommentere i denne visning.');
        }
        $body = trim($body);
        $this->validateComment($body);
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $company = (new Company())->find($companyId, true);
            if (!$company) {
                throw new \DomainException('Kunden findes ikke.');
            }
            if ($actor['role'] === 'client') {
                $this->clientAllowed($company);
            }
            if (!(new Post())->findForCompany($postId, $companyId, true)) {
                throw new \DomainException('Opslaget findes ikke hos kunden.');
            }
            (new Comment())->createPost($postId, $companyId, (int)$actor['id'], $body);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public function check(?int $companyId = null, ?DateTimeImmutable $at = null): int
    {
        if (Auth::isPreviewing()) {
            return 0;
        }
        if ((Auth::user()['role']??'') === 'client') {
            $owner = (int)Auth::user()['company_id'];
            if ($companyId !== null && $companyId !== $owner) {
                throw new \DomainException('Du har ikke adgang til denne kunde.');
            }
            $companyId = $owner;
        }
        $at = ($at??new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('UTC'));
        $companies = $companyId === null?(new Company())->all():array_filter([(new Company())->find($companyId)]);
        $count = 0;
        foreach ($companies as $company) {
            if (!$company['active'] || !$company['approval_enabled'] || $company['auto_approve_hours'] === null || !in_array('content_plan', (new CompanyModule())->enabled((int)$company['id']), true)) {
                continue;
            }
            $deadline = $at->modify('+' . (int)$company['auto_approve_hours'] . ' hours')->format('Y-m-d H:i:s');
            foreach ((new Post())->autoCandidates((int)$company['id'], $deadline) as $id) {
                $db = Database::connection();
                $db->beginTransaction();
                try {
                    $fresh = (new Company())->find((int)$company['id'], true);
                    $post = (new Post())->findForCompany((int)$id, (int)$company['id'], true);
                    if ($fresh && $fresh['active'] && $fresh['approval_enabled'] && $fresh['auto_approve_hours'] !== null && in_array('content_plan', (new CompanyModule())->enabled((int)$company['id']), true) && $post && $post['status'] === 'awaiting_approval' && $post['publish_at'] !== null && $this->mediaVisible($post) && $post['publish_at']<$at->modify('+' . (int)$fresh['auto_approve_hours'] . ' hours')->format('Y-m-d H:i:s')) {
                        (new Post())->status((int)$id, (int)$company['id'], 'approved', null, true, $at->format('Y-m-d H:i:s'));
                        $this->queue((new Post())->findForCompany((int)$id, (int)$company['id']), 'auto_approved', $fresh);
                        $count++;
                    }
                    $db->commit();
                } catch (\Throwable $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    throw $e;
                }
            }
        }
        $this->flush($companyId);
        return $count;
    }

    public function reorder(int $companyId, array $period, array $ids): void
    {
        if ((Auth::user()['role']??'') !== 'admin' || Auth::isPreviewing()) {
            throw new \DomainException('Du kan ikke ændre rækkefølgen her.');
        }
        $db = Database::connection();
        $db->beginTransaction();
        try {
            (new Company())->find($companyId, true);
            $current = array_map(static fn(array $p):int => (int)$p['id'], (new Post())->inMonth($companyId, $period, true, true));
            $expected = $current;
            sort($expected);
            $given = [];
            foreach ($ids as $id) {
                if (!is_string($id) || !ctype_digit($id) || strlen($id)>18) {
                    throw new \DomainException('Rækkefølgen er ugyldig. Genindlæs siden.');
                }
                $given[] = (int)$id;
            }
            $sorted = $given;
            sort($sorted);
            if ($sorted !== $expected) {
                throw new \DomainException('Opslagene er ændret, eller listen er ufuldstændig. Genindlæs siden.');
            }
            (new Post())->reorder($companyId, $given);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public function flush(?int $companyId = null): void
    {
        if (Auth::isPreviewing()) {
            return;
        }
        if ((Auth::user()['role']??'') === 'client') {
            $owner = (int)Auth::user()['company_id'];
            if ($companyId !== null && $companyId !== $owner) {
                throw new \DomainException('Du har ikke adgang til denne kunde.');
            }
            $companyId = $owner;
        }
        $model = new PostNotification();
        foreach ($model->pending($companyId) as $pending) {
            $row = $model->claim((int)$pending['id']);
            if (!$row) {
                continue;
            }
            try {
                if (($this->notify)($row)) {
                    $model->sent((int)$row['id']);
                }
            } catch (\Throwable $e) {
                error_log('Opslagsmail fejlede (' . get_class($e) . ').');
            } finally {
                $model->unlock((int)$row['id']);
            }
        }
    }

    private function queue(array $post, string $event, array $company): void
    {
        (new PostNotification())->queue($post, $event, $event === 'awaiting_approval'?$company['contact_email']:(string)Config::get('admin_email'));
    }

    private function validateComment(string $body): void
    {
        if ($body === '' || strlen($body)>65535 || !preg_match('//u', $body)) {
            throw new \DomainException('Skriv en kommentar på højst 65.535 bytes.');
        }
    }
    private function mediaVisible(array $post): bool
    {
        $ids = array_column((new PostFile())->forPost((int) $post['id'], (int) $post['company_id']), 'id');
        if ($post['grid_file_id'] !== null) { $ids[] = $post['grid_file_id']; }
        foreach (array_unique($ids) as $id) {
            if (!(new File())->clientVisible((int) $id, (int) $post['company_id'])) { return false; }
        }
        return true;
    }
}
