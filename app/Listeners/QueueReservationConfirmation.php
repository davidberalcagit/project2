<?php

namespace App\Listeners;

use App\Events\ReservationCreated;
use App\Jobs\SendReservationCreatedEmail;

class QueueReservationConfirmation
{
    public function handle(ReservationCreated $event): void
    {
        SendReservationCreatedEmail::dispatch($event->reserve);
    }
}
