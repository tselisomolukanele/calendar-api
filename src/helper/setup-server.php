<?php

declare(strict_types=1);

require_once('../../vendor/autoload.php');

use Slim\App;

$app = new App([
    'settings' => [
        'displayErrorDetails' => true,
    ],
]);

?>