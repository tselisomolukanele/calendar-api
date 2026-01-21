<?php

require_once('../../vendor/autoload.php');
require_once('../helper/setup-server.php');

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

$app->post('/calendar/api/booked-event', function (Request $request, Response $response, array $args) {

    $parsedBody = json_decode($request->getBody()->getContents(), true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $eventData = $parsedBody;
    } else {
        $response->getBody()->write(json_encode(['error' => 'Invalid JSON']));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
    }

    saveBookedEvent($eventData);

    $ics = new ICS("2023-12-25 09:00", "2023-12-25 10:00", "Christmas Event", "Celebrate Christmas with family and friends.", "Home");
    sendEmailNotification($eventData, $ics);
    
    $response->getBody()->write(json_encode($eventData));

    return $response->withHeader('Content-Type', 'application/json');
});

function saveBookedEvent($bookedEvent)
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

    $sql = "insert into booked_event (id, event_id, start_time, guest) select max(id) + 1, $1, $2, $3 from booked_event";

    // Execute query with parameters
    $result = pg_query_params($conn, $sql, [$bookedEvent['event_id'], $bookedEvent['start_time'], $bookedEvent['guest']]);

    // Close the connection
    pg_close($conn);
}

function sendEmailNotification($eventDetails, $ics)
{
    $to = $eventDetails['guest'];
    $subject = "Booking Confirmation";
    $message = 'Your booking for the event ID ' . $eventDetails['event_id'] . ' on ' . $eventDetails['start_time'] . ' has been confirmed.';
    $from = 'calendar@dintlha.africa';
    $boundary = uniqid();
    $headers = "From: $from\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";

    $filename = 'event.ics';
    $attachment = chunk_split(base64_encode($ics->data));

    // Construct email body with message and attachment
    $body = "--$boundary\r\n";
    $body .= "Content-Type: text/plain; charset=ISO-8859-1\r\n";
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

?>