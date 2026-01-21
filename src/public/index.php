<?php

use \Psr\Http\Message\ServerRequestInterface as Request;
use \Psr\Http\Message\ResponseInterface as Response;

require_once('../../vendor/autoload.php');
require_once('../helper/setup.php');
require_once('../controller/slot.php');
require_once('../controller/booked-event.php');
require_once('../controller/event.php');

$app->get('/', function (Request $request, Response $response, array $args) {
    $response->getBody()->write("Welcome to the Calendar API Server!");

    return $response;
});

$app->run();

?>