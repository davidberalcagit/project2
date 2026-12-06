<?php

namespace App\Jobs;

use App\Mail\BorrowReturnedMail;
use App\Models\Borrow;
use App\Models\PendingNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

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

        PendingNotification::query()
            ->where('deduplication_key', 'returned-borrow-'.$this->borrow->getKey())
            ->update(['status' => PendingNotification::STATUS_SENT]);
    }

    public function failed(?Throwable $exception): void
    {
        PendingNotification::query()
            ->where('deduplication_key', 'returned-borrow-'.$this->borrow->getKey())
            ->update(['status' => PendingNotification::STATUS_PENDING]);
    }
}
