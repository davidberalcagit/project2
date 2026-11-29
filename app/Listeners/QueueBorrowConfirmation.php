<?php

namespace App\Listeners;

use App\Events\BorrowCreated;
use App\Jobs\SendBorrowCreatedEmail;

class QueueBorrowConfirmation
{
    public function handle(BorrowCreated $event): void
    {
        SendBorrowCreatedEmail::dispatch($event->borrow);
    }
}
