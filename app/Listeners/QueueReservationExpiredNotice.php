<?php

namespace App\Listeners;

use App\Events\ReservationExpired;
use App\Jobs\SendReservationExpiredEmail;

class QueueReservationExpiredNotice
{
    public function handle(ReservationExpired $event): void
    {
        SendReservationExpiredEmail::dispatch($event->reserve);
    }
}
