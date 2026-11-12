<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\{Auth, Request, Response};
use App\Models\{CompanyModule, CompanyResource, File};

final class FileController
{
    public function show(Request $request, string $id): void
    {
        if (!ctype_digit($id) || strlen($id)>18) {
            Response::error(404);
        }
        if (Auth::user()['role'] === 'admin' && !Auth::isPreviewing()) {
            $file = (new File())->find((int)$id);
        } else {
            $file = (new CompanyResource())->findOwned('files', (int)$id);
            $modules = (new CompanyModule())->enabled(Auth::companyId());
            $messageFile = $file['folder_id'] === null && in_array('contact', $modules, true) && (new \App\Models\Message())->hasAttachment(Auth::companyId(), (int)$id);
            if (!$messageFile) {
                if (!(new File())->clientVisible((int)$id, Auth::companyId())) { Response::error(404); }
                $allowed = (in_array('analytics', $modules, true) && (new \App\Models\MonthlyReport())->exposesImage(Auth::companyId(), (int)$id)) || in_array('content', $modules, true) || (in_array('brand', $modules, true) && $file['is_brand_asset']) || (in_array('content_plan', $modules, true) && (new File())->onPost((int)$id, Auth::companyId()));
                if (!$allowed) { Response::error(404); }
            }
        }
        if (!$file || !preg_match('/^[a-f0-9]{32,64}\.(jpg|jpeg|png|webp|gif|mp4|mov|pdf)$/D', $file['stored_name'])) {
            Response::error(404);
        }
        $uploads = realpath(APP_ROOT . '/storage/uploads');
        $base = realpath(APP_ROOT . '/storage/uploads/' . (int)$file['company_id']);
        if ($uploads === false || $base === false || $base !== ($uploads . DIRECTORY_SEPARATOR . (int) $file['company_id'])) {
            Response::error(404);
        }
        $path = $base === false?false:realpath($base . '/' . $file['stored_name']);
        if ($path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            Response::error(404);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/mp4', 'video/quicktime', 'application/pdf'], true) || $mime !== $file['mime']) {
            Response::error(404);
        }
        $size = filesize($path);
        $start = 0;
        $end = $size-1;
        $partial = false;
        if (isset($_SERVER['HTTP_RANGE'])) {
            $range = $_SERVER['HTTP_RANGE'];
            if (!preg_match('/^bytes=([0-9]{0,18})-([0-9]{0,18})$/D', $range, $m) || ($m[1] === '' && $m[2] === '')) {
                $this->rangeError($size);
            }
            if ($m[1] === '') {
                $start = max(0, $size-(int)$m[2]);
            } else {
                $start = (int)$m[1];
            }
            if ($m[1] !== '' && $m[2] !== '') {
                $end = min($end, (int)$m[2]);
            }
            if ($start>$end || $start >= $size) {
                $this->rangeError($size);
            }
            $partial = true;
        }
        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        $name = str_replace(["\r", "\n"], '', $file['original_name']);
        header('Content-Disposition: ' . ($request->query('download') === '1' || $mime === 'application/pdf'?'attachment':'inline') . '; filename="download"; filename*=UTF-8\'\'' . rawurlencode($name));
        if ($partial) {
            http_response_code(206);
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
        }
        header('Content-Length: ' . ($end-$start + 1));
        session_write_close();
        if ($request->method() === 'HEAD') {
            return;
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('Filen kunne ikke åbnes.');
        }
        fseek($handle, $start);
        $remaining = $end-$start + 1;
        while ($remaining>0 && !feof($handle) && !connection_aborted()) {
            $chunk = fread($handle, min(1048576, $remaining));
            if ($chunk === false) {
                break;
            }
            echo $chunk;
            $remaining-=strlen($chunk);
        }
        fclose($handle);
    }

    private function rangeError(int $size): never
    {
        http_response_code(416);
        header('Content-Range: bytes */' . $size);
        exit;
    }
}
