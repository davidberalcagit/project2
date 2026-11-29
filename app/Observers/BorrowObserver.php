<?php

namespace App\Observers;

use App\Events\BorrowCreated;
use App\Models\Borrow;

class BorrowObserver
{
    public function created(Borrow $borrow): void
    {
        BorrowCreated::dispatch($borrow);
    }
}
