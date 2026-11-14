<?php
declare(strict_types=1);
namespace App\Core;
final class ErrorHandler
{
    private static ?string $reserve = null;

    public static function register(): void
    {
        self::$reserve = str_repeat(' ', 131072);
        set_exception_handler([self::class, 'handle']);
        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
                self::$reserve = null;
                self::handle(new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
            }
        });
    }

    public static function handle(\Throwable $error): void
    {
        self::$reserve = null;
        $reference = bin2hex(random_bytes(6));
        error_log('[' . $reference . '] ' . (string) $error);
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, 'Der opstod en fejl. Se den private log. Reference: ' . $reference . PHP_EOL);
            exit(1);
        }
        // Fjern delvist renderede skabeloner, så fejl aldrig blandes med deres output.
        while (ob_get_level() > 0) { ob_end_clean(); }
        if (!headers_sent()) {
            header_remove('Content-Length');
            SecurityHeaders::send();
            http_response_code(500);
        }
        if((new Request())->path()==='/api/forespoergsel'){Response::json(503,['success'=>false,'message'=>'Forespørgslen kunne ikke modtages lige nu.']);}
        try {
            View::render('errors/server', [
                'title' => 'Vi kunne ikke vise siden',
                'reference' => $reference,
                'details' => Config::get('debug', false) === true ? (string) $error : null,
            ], 'error');
        } catch (\Throwable $renderError) {
            while (ob_get_level() > 0) { ob_end_clean(); }
            error_log('Fejlsiden kunne ikke vises (' . get_class($renderError) . ').');
            echo '<!doctype html><html lang="da"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Vi kunne ikke vise siden</title><link rel="icon" href="/favicon.ico" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png"><link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png"><link rel="apple-touch-icon" href="/apple-touch-icon.png"><link rel="manifest" href="/site.webmanifest"><meta name="theme-color" content="#FEA77A"></head><body><main><h1>Vi kunne ikke vise siden</h1><p>Prøv igen om lidt. Kontakt Emma, hvis problemet fortsætter.</p><p>Fejlreference: ' . e($reference) . '</p></main></body></html>';
        }
    }
}
