<?php

use \Psr\Http\Message\ServerRequestInterface as Request;
use \Psr\Http\Message\ResponseInterface as Response;

require_once('../../vendor/autoload.php');
require_once('../helper/setup-server.php');

$app->get('/api/slots', function (Request $request, Response $response, array $args) {

    $params = $request->getQueryParams();
    $date = new DateTime($params['date']) ?? new DateTime();

    $response->getBody()->write("for date" . $date->format('Y-m-d'));

    return $response;
});

?>