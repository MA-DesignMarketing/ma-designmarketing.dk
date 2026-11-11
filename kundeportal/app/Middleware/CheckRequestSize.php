<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\{Request,Response};
use App\Services\UploadService;

final class CheckRequestSize
{
    public function handle(Request $request): void
    {
        $limit = UploadService::iniBytes((string) ini_get('post_max_size'));
        $length = (string) ($_SERVER['CONTENT_LENGTH'] ?? '');
        if ($request->method() === 'POST' && $limit > 0 && ctype_digit($length) && (float) $length > $limit) {
            Response::error(413);
        }
    }
}
