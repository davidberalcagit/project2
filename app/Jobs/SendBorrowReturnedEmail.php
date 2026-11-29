<?php

namespace App\Jobs;

use App\Mail\BorrowReturnedMail;
use App\Models\Borrow;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendBorrowReturnedEmail implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public Borrow $borrow) {}

    public function uniqueId(): string
    {
        return (string) $this->borrow->getKey();
    }

    public function handle(): void
    {
        Mail::to($this->borrow->user->email)
            ->send(new BorrowReturnedMail($this->borrow));
    }
}
