<?php

namespace App\Observers;

use App\Events\ReservationCreated;
use App\Models\Reserve;

class ReserveObserver
{
    public function created(Reserve $reserve): void
    {
        ReservationCreated::dispatch($reserve);
    }
}
