<?php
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
    public $id;
    public $title;
    public $duration;
    public $host;
    public $location;
    public $notes;

    public function __construct($id, $title, $duration, $host, $location, $notes)
    {
        $this->id = $id;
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

?>