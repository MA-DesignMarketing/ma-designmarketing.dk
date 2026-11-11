<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\{Auth, Request, Response};

final class ReadOnlyPreview
{
    public function handle(Request $request): void
    {
        // Gælder globalt, også auth-ruter og kommende moduler. Kun sessionsafslutning tillades.
        if (Auth::isPreviewing() && !in_array($request->method(), ['GET', 'HEAD'], true)) {
            if ($request->method() !== 'POST' || !in_array($request->path(), ['/admin/stop-visning', '/logout'], true)) {
                Response::error(403);
            }
        }
    }
}
