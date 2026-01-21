<?php

require_once('../../vendor/autoload.php');
require_once('../helper/setup-server.php');

use \Psr\Http\Message\ServerRequestInterface as Request;
use \Psr\Http\Message\ResponseInterface as Response;

class TimeSlot
{
    public $startTime;
    public $endTime;
    public $available;

    public function __construct($startTime, $endTime, $available)
    {
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->available = $available;
    }
}

class Event
{
    public $title;
    public $duration;
    public $host;
    public $location;
    public $notes;

    public function __construct($title, $duration, $host, $location, $notes)
    {
        $this->title = $title;
        $this->duration = $duration;
        $this->host = $host;
        $this->location = $location;
        $this->notes = $notes;
    }
}

class BookedEvent
{
    public $event;
    public $timeSlot;
    public $guest;

    public function __construct($event, $timeSlot, $guest)
    {
        $this->event = $event;
        $this->timeSlot = $timeSlot;
        $this->guest = $guest;
    }
}

$app->get('/calendar/api/slots', function (Request $request, Response $response, array $args) {

    $params = $request->getQueryParams();
    $date = new DateTime($params['date']) ?? new DateTime();

    $bookedEvents = fetchBookedEvents($date);


    $date->setTime(15, 0, 0);

    $timeSlots = [
        new TimeSlot(date_format(new DateTime(date_format($date, 'Y-m-d') . '08:00'), "Y-m-d H:i"), date_format(new DateTime(date_format($date, 'Y-m-d') . '09:00'), "Y-m-d H:i"), true),
        new TimeSlot(date_format(new DateTime(date_format($date, 'Y-m-d') . '09:00'), "Y-m-d H:i"), date_format(new DateTime(date_format($date, 'Y-m-d') . '10:00'), "Y-m-d H:i"), true),
        new TimeSlot(date_format(new DateTime(date_format($date, 'Y-m-d') . '10:00'), "Y-m-d H:i"), date_format(new DateTime(date_format($date, 'Y-m-d') . '11:00'), "Y-m-d H:i"), true),
        new TimeSlot(date_format(new DateTime(date_format($date, 'Y-m-d') . '14:00'), "Y-m-d H:i"), date_format(new DateTime(date_format($date, 'Y-m-d') . '15:00'), "Y-m-d H:i"), true),
        new TimeSlot(date_format(new DateTime(date_format($date, 'Y-m-d') . '15:00'), "Y-m-d H:i"), date_format(new DateTime(date_format($date, 'Y-m-d') . '16:00'), "Y-m-d H:i"), true),
        new TimeSlot(date_format(new DateTime(date_format($date, 'Y-m-d') . '16:00'), "Y-m-d H:i"), date_format(new DateTime(date_format($date, 'Y-m-d') . '17:00'), "Y-m-d H:i"), true),
    ];

    foreach ($timeSlots as $slot) {
        foreach ($bookedEvents as $bookedEvent) {
            if ($slot->startTime === (new DateTime($bookedEvent->timeSlot->startTime))->format('Y-m-d H:i')) {
                $slot->available = false;
            }
        }
    }

    $response->getBody()->write(json_encode($timeSlots, JSON_PRETTY_PRINT));

    return $response
        ->withHeader('Content-Type', 'application/json')
        ->withStatus(200);
});

function fetchBookedEvents($date)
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

    $formattedDate = $date->format('Y-m-d');

    $sql =
        "SELECT be.id, be.event_id, be.start_time, be.guest, e.id as event_id, e.title, e.duration, e.host, e.location, e.notes FROM booked_event be join event e on be.event_id = e.id WHERE TO_CHAR(be.start_time , 'YYYY-MM-DD') = $1";

    // Execute query with parameters
    $result = pg_query_params($conn, $sql, [$formattedDate]);

    if (!$result) {
        die("Query failed: " . pg_last_error($conn));
    }

    $bookedEvents = [];

    while ($row = pg_fetch_assoc($result)) {
        $bookedEvents[] = new BookedEvent(
            new Event(
                $row['title'],
                intval($row['duration']),
                $row['host'],
                $row['location'],
                $row['notes']
            ),
            new TimeSlot(
                $row['start_time'],
                (new DateTime($row['start_time']))->modify('+' . intval($row['duration']) . ' minutes')->format('Y-m-d H:i:s'),
                false
            ),
            $row['guest']
        );
    }

    // Free result memory
    pg_free_result($result);

    // Close connection
    pg_close($conn);

    return $bookedEvents;
}

?>