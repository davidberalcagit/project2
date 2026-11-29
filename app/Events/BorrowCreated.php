<?php

namespace App\Events;

use App\Models\Borrow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class BorrowCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public Borrow $borrow) {}
}
