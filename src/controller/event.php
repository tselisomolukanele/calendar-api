<?php

require_once('../../vendor/autoload.php');

use \Psr\Http\Message\ServerRequestInterface as Request;
use \Psr\Http\Message\ResponseInterface as Response;

$app->get('/calendar/api/event', function (Request $request, Response $response, array $args) {

    $events = fetchEvents();

    $response->getBody()->write(json_encode($events, JSON_PRETTY_PRINT));

    return $response
        ->withHeader('Content-Type', 'application/json')
        ->withStatus(200);
});

function fetchEvents()
{
    $host = "localhost";
    $port = "5432";
    $dbname = "calendar";
    $user = "postgres";
    $password = "rO0tuser";

    // Create connection string
    $conn_string = "host=$host port=$port dbname=$dbname user=$user password=$password";

    // Connect to PostgreSQL
    $conn = pg_connect($conn_string);

    // Check connection
    if (!$conn) {
        die("Error: Unable to connect to PostgreSQL database.\n" . pg_last_error());
    }

    $sql =
        "SELECT id, title, duration, host, location, notes FROM public.event";

    // Execute query with parameters
    $result = pg_query_params($conn, $sql, []);

    if (!$result) {
        die("Query failed: " . pg_last_error($conn));
    }

    $events = [];

    while ($row = pg_fetch_assoc($result)) {
        $events[] = new Event(
            id: $row["id"],
            title: $row['title'],
            duration: intval($row['duration']),
            host: $row['host'],
            location: $row['location'],
            notes: $row['notes']
        );
    }

    // Free result memory
    pg_free_result($result);

    // Close connection
    pg_close($conn);

    return $events;
}

?>