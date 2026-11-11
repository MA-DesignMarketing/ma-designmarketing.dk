<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/app/autoload.php';

use App\Core\{Config, Csrf, Request, Router, Session, View};

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FEJL: ' . $label);
    }
    $checks++;
}
$config = require APP_ROOT . '/config/config.example.php';
Config::load($config);
check(e('<script>"\'&') === '&lt;script&gt;&quot;&#039;&amp;', 'HTML escapes');
check(danish_date('2026-11-10') === '10. november 2026', 'Dansk dato');
check(kr(4200) === '4.200 kr.', 'Dansk beløb');
$_SESSION = [];
$token = Csrf::token();
check(strlen($token) === 64 && Csrf::valid($token), 'CSRF korrekt token');
check(!Csrf::valid('') && !Csrf::valid(str_repeat('0', 64)), 'CSRF afviser forkert token');
check(Csrf::token() === $token, 'CSRF virker i flere faner');

$config['base_url'] = 'http://localhost:18888/portal';
$config['session_secure'] = false;
Config::load($config);
$_SERVER['REQUEST_URI'] = '/portal/nulstil/abc123?ignored=true';
$_SERVER['REQUEST_METHOD'] = 'GET';
$request = new Request();
check($request->path() === '/nulstil/abc123', 'Submappe og query');
$captured = '';
$router = new Router();
$router->add('GET', '/nulstil/{token}', static function (Request $request, string $token) use (&$captured): void {
    $captured = $token;
});
$router->dispatch($request);
check($captured === 'abc123', 'Dynamisk routeparameter');
$_POST['email'] = ['malformed'];
check($request->input('email') === '', 'Array-input afvises');

$config['base_url'] = 'http://kundeportal.ma-designmarketing.dk';
try {
    Config::load($config);
    check(false, 'Offentlig HTTP skal afvises');
} catch (RuntimeException $error) {
    check(true, 'Offentlig HTTP afvist');
}
$config['base_url'] = 'https://kundeportal.ma-designmarketing.dk';
try {
    Config::load($config);
    check(false, 'Offentlig usikker cookie skal afvises');
} catch (RuntimeException $error) {
    check(true, 'Offentlig usikker cookie afvist');
}
$config['base_url'] = 'http://localhost:18888';
$config['session_name'] = 'ma_portal_security_test';
$config['session_secure'] = true;
Config::load($config);
$_SESSION = [];
Session::start();
$cookie = session_get_cookie_params();
check($cookie['secure'] && $cookie['httponly'] && $cookie['samesite'] === 'Lax', 'Cookiepolitikker');
$oldId = session_id();
$_SESSION['user_id'] = 99;
Session::clear();
check(session_id() !== $oldId && !isset($_SESSION['user_id']), 'Session regenereres og tømmes');
$_SESSION['last_activity'] = time() - 28801;
$_SESSION['user_id'] = 99;
session_write_close();
Session::start();
check(!isset($_SESSION['user_id']), 'Otte timers inaktivitet afviser gammel session');
session_destroy();

ob_start();
View::render('auth/login', ['title' => 'Login']);
$html = (string) ob_get_clean();
check(str_contains($html, 'name="_token"') && str_contains($html, 'autocomplete="current-password"'), 'Loginformular');
foreach (['client', 'admin'] as $layout) {
    ob_start();
    View::render('client/overview', [
        'title' => 'Test', 'user' => ['name' => '<script>'],
        'company' => ['name' => '<b>Firma</b>'], 'modules' => ['agreement', 'contact'],
    ], $layout);
    $html = (string) ob_get_clean();
    check(!str_contains($html, '<script>') && str_contains($html, '&lt;b&gt;Firma&lt;/b&gt;'), 'Layout escapes ' . $layout);
    if ($layout === 'client') {
        check(str_contains($html, '/aftale') && !str_contains($html, '/brand"'), 'Kundemenu filtreres');
    }
}
echo $checks . " sikkerhedstjek bestået.\n";
