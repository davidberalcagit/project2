<?php

namespace App\Events;

use App\Models\Reserve;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class ReservationCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Reserve $reserve) {}
}
