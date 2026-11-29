<?php

namespace App\Listeners;

use App\Events\BorrowOverdue;
use App\Jobs\SendBorrowOverdueEmail;

class QueueBorrowOverdueNotice
{
    public function handle(BorrowOverdue $event): void
    {
        SendBorrowOverdueEmail::dispatch($event->borrow);
    }
}
