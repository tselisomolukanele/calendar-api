<?php

declare(strict_types=1);

require_once('../../vendor/autoload.php');
require_once('../../vendor/autoload.php');
require_once('../model/model.php');

use Slim\App;

$GLOBALS['CALENDAR_FE_URL'] = 'http://localhost:8100';

$app = new App([
    'settings' => [
        'displayErrorDetails' => true,
    ],
]);

$app->options('/{routes:.+}', function ($request, $response, $args) {
    return $response;
});

$app->add(function ($req, $res, $next) {
    $response = $next($req, $res);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS');
});

?>