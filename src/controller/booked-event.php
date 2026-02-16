<?php

require_once('../../vendor/autoload.php');

use \Psr\Http\Message\ServerRequestInterface as Request;
use \Psr\Http\Message\ResponseInterface as Response;
class ICS
{
    var $data;
    var $name;

    function __construct($start, $end, $name, $description, $location)
    {
        $this->name = $name;
        $this->data = "BEGIN:VCALENDAR\nVERSION:2.0\nMETHOD:PUBLISH\nBEGIN:VEVENT\nDTSTART:" . date("Ymd\THis\Z", strtotime($start)) . "\nDTEND:" . date("Ymd\THis\Z", strtotime($end)) . "\nLOCATION:" . $location . "\nTRANSP:OPAQUE\nSEQUENCE:0\nUID:\nDTSTAMP:" . date("Ymd\THis\Z") . "\nSUMMARY:" . $name . "\nDESCRIPTION:" . $description . "\nPRIORITY:1\nCLASS:PUBLIC\nBEGIN:VALARM\nTRIGGER:-PT10080M\nACTION:DISPLAY\nDESCRIPTION:Reminder\nEND:VALARM\nEND:VEVENT\nEND:VCALENDAR\n";
    }

}

$app->put('/calendar/api/booked-event/{booked_event_id}', function (Request $request, Response $response, array $args) {
    $id = $args['booked_event_id'];

    guestConfirmationUpdate($id);

    $response->getBody()->write("Operation successful: " . htmlspecialchars($id));
    return $response;
});

$app->get('/calendar/api/booked-event/{booked_event_id}', function (Request $request, Response $response, array $args) {
    $id = $args['booked_event_id'];

    $bookedEvent = fetchBookedEvent($id);

    $response->getBody()->write(json_encode($bookedEvent));

        return $response
        ->withHeader('Content-Type', 'application/json')
        ->withStatus(200);
});

function guestConfirmationUpdate($id)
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
        "update booked_event set guest_status = 'CONFIRMED' where id = $1";

    // Execute query with parameters
    $result = pg_query_params($conn, $sql, [$id]);

    if (!$result) {
        die("Query failed: " . pg_last_error($conn));
    }

    // Free result memory
    pg_free_result($result);

    // Close connection
    pg_close($conn);
}

$app->post('/calendar/api/booked-event', function (Request $request, Response $response, array $args) {

    $parsedBody = json_decode($request->getBody()->getContents(), true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $eventData = $parsedBody;
    } else {
        $response->getBody()->write(json_encode(['error' => 'Invalid JSON']));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
    }

    $bookedEventId = saveBookedEvent($eventData);

    $event = fetchEvent($eventData['event_id']);

    $endDate = date_create($eventData['start_time']);
    date_add($endDate, date_interval_create_from_date_string("$event->duration minutes"));

    $ics = new ICS(
        $eventData['start_time'],
        $endDate->format('Y-m-d H:i'),
        $event->title,
        $event->notes,
        $event->location
    );

    sendEmailNotification($eventData, $event, $bookedEventId, $ics);

    $response->getBody()->write(json_encode($eventData));

    return $response->withHeader('Content-Type', 'application/json');
});

function saveBookedEvent($bookedEvent): int
{
    $host = "localhost";
    $port = "5432";
    $dbname = "calendar";
    $user = "postgres";
    $password = "rO0tuser";

    $conn_string = "host=$host port=$port dbname=$dbname user=$user password=$password";

    // Connect to PostgreSQL
    $conn = pg_connect($conn_string);

    if (!$conn) {
        die("Error: Unable to connect to the database.\n");
    }

    $sql = "insert into booked_event (id, event_id, start_time, guest) select coalesce(max(id), 0) + 1, $1, $2, $3 from booked_event RETURNING id";

    // Execute query with parameters
    $result = pg_query_params($conn, $sql, [$bookedEvent['event_id'], $bookedEvent['start_time'], $bookedEvent['guest']]);

    $row = pg_fetch_assoc($result);

    // Close the connection
    pg_close($conn);

    return $row['id'];
}

function sendEmailNotification($eventDetails, $event, $bookedEventId, $ics)
{
    $to = $eventDetails['guest'];
    $subject = "Booking Confirmation";
    $message = 'Please click to confirm your booking for ' . $event->title . $GLOBALS['CALENDAR_FE_URL'] . '/confirm-booking/' . $bookedEventId;

    $message = '
<html>
<head>
  <title>HTML Email Test</title>
</head>
<body>
  <h2>Hello!</h2>
  <p>Please click to confirm your booking for ' . $event->title . '</p>' .
        '<p><a href="' . $GLOBALS['CALENDAR_FE_URL'] . '/confirm-booking?booking-id=' . $bookedEventId . '">confirm booking</a></p>
</body>
</html>
';

    $from = 'calendar@dintlha.africa';
    $boundary = uniqid();
    $headers = "From: $from\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";

    $filename = 'event.ics';
    $attachment = chunk_split(base64_encode($ics->data));

    // Construct email body with message and attachment
    $body = "--$boundary\r\n";
    $body .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($message)); // Encode message

    // Add attachment to the email body
    $body .= "--$boundary\r\n";
    $body .= "Content-Type: text/calendar; name=\"$filename\"\r\n";
    $body .= "Content-Disposition: attachment; filename=\"$filename\"\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n";
    $body .= "X-Attachment-Id: " . rand(1000, 99999) . "\r\n\r\n";
    $body .= $attachment; // Append encoded file content

    mail($to, $subject, $body, $headers);
}

function fetchEvent($id)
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
        "SELECT id, title, duration, host, location, notes FROM public.event where id = $1";

    // Execute query with parameters
    $result = pg_query_params($conn, $sql, [$id]);

    if (!$result) {
        die("Query failed: " . pg_last_error($conn));
    }

    while ($row = pg_fetch_assoc($result)) {
        $event = new Event(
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

    return $event;
}

function fetchBookedEvent($id)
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
        "SELECT be.id, be.event_id, be.start_time, be.guest, e.id as event_id, e.title, e.duration, e.host, e.location, e.notes FROM booked_event be join event e on be.event_id = e.id WHERE be.id = $1";

    // Execute query with parameters
    $result = pg_query_params($conn, $sql, [$id]);

    if (!$result) {
        die("Query failed: " . pg_last_error($conn));
    }

    while ($row = pg_fetch_assoc($result)) {
        $bookedEvent = new BookedEvent(
            new Event(
                id: $row["event_id"],
                title: $row['title'],
                duration: intval($row['duration']),
                host: $row['host'],
                location: $row['location'],
                notes: $row['notes']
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

    return $bookedEvent;
}

?>