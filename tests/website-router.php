<?php
declare(strict_types=1);
// Kun router til PHPs lokale udviklingsserver. Apache bruger mappernes .htaccess.
if(PHP_SAPI!=='cli-server'){http_response_code(404);exit;}
$path=rawurldecode((string)parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
if(preg_match('~^/(?:private|tests|docs|config|storage)(?:/|$)~',$path)||str_contains($path,'..')){http_response_code(403);exit;}
return false;
