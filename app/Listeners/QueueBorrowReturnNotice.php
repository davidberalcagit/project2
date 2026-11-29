<?php

namespace App\Listeners;

use App\Events\BorrowReturned;
use App\Jobs\SendBorrowReturnedEmail;

class QueueBorrowReturnNotice
{
    public function handle(BorrowReturned $event): void
    {
        SendBorrowReturnedEmail::dispatch($event->borrow);
    }
}
