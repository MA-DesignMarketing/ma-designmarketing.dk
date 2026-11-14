<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
$approved = (new App\Services\ApprovalService())->check();
echo "Automatisk godkendte opslag: " . $approved . PHP_EOL;
$completed = (new App\Services\MeterService())->checkAll();
echo "Forbrugsadvarsler afsluttet: " . $completed . PHP_EOL;

(new App\Services\MessageService())->flush();
echo "Beskednotifikationer behandlet." . PHP_EOL;

$deleted=(new App\Services\LeadService())->cleanup();
echo "Automatisk slettede forespørgsler: ".$deleted.PHP_EOL;
