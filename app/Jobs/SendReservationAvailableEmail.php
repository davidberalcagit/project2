<?php

namespace App\Jobs;

use App\Mail\ReservationAvailableMail;
use App\Models\PendingNotification;
use App\Models\Reserve;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendReservationAvailableEmail implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public int $uniqueFor = 3600;

    public function __construct(public Reserve $reserve) {}

    public function uniqueId(): string
    {
        return (string) $this->reserve->getKey();
    }

    public function handle(): void
    {
        Mail::to($this->reserve->user->email)
            ->send(new ReservationAvailableMail($this->reserve));

        PendingNotification::query()
            ->where('deduplication_key', 'available-reservation-'.$this->reserve->getKey())
            ->update(['status' => PendingNotification::STATUS_SENT]);
    }

    public function failed(?Throwable $exception): void
    {
        PendingNotification::query()
            ->where('deduplication_key', 'available-reservation-'.$this->reserve->getKey())
            ->update(['status' => PendingNotification::STATUS_PENDING]);
    }
}
