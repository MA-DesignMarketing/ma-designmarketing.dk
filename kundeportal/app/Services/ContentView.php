<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Models\{Comment, File, Pillar, Post, PostFile, User};

final class ContentView
{
    public static function plan(int $companyId, array $period): array
    {
        $files = [];
        foreach ((new File())->forCompany($companyId) as $file) {
            if ((Auth::user()['role'] ?? '') === 'admin' && !Auth::isPreviewing() || (new File())->clientVisible((int) $file['id'], $companyId)) {
                $files[(int)$file['id']] = $file;
            }
        }
        $pillars = [];
        foreach ((new Pillar())->forCompany($companyId) as $pillar) {
            $pillars[(int)$pillar['id']] = $pillar;
        }
        $posts = (new Post())->inMonth($companyId, $period);
        $days = [];
        foreach ($posts as $post) {
            $key = substr(ContentPeriod::localInput($post['publish_at']), 0, 10);
            $days[$key][] = $post;
        }
        return ['period' => $period, 'posts' => $posts, 'gridPosts' => (new Post())->inMonth($companyId, $period, true), 'undated' => (new Post())->undated($companyId), 'awaiting' => (new Post())->awaiting($companyId), 'files' => $files, 'pillars' => $pillars, 'days' => $days, 'distribution' => (new Pillar())->distribution($companyId, $period)];
    }

    public static function detail(array $post): array
    {
        $data = self::plan((int)$post['company_id'], ContentPeriod::month(substr(ContentPeriod::localInput($post['publish_at'])?:date('Y-m'), 0, 7)));
        return $data + ['post' => $post, 'postFiles' => array_values(array_filter((new PostFile())->forPost((int)$post['id'], (int)$post['company_id']), static fn(array $file): bool => ((Auth::user()['role'] ?? '') === 'admin' && !Auth::isPreviewing()) || (new File())->clientVisible((int) $file['id'], (int) $post['company_id']))), 'comments' => (new Comment())->forPost((int)$post['id'], (int)$post['company_id']), 'approver' => $post['approved_by']?(new User())->find((int)$post['approved_by']):null];
    }
}
