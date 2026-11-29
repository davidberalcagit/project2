<?php

namespace App\Jobs;

use App\Mail\ReservationCreatedMail;
use App\Models\Reserve;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendReservationCreatedEmail implements ShouldBeUnique, ShouldQueue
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
            ->send(new ReservationCreatedMail($this->reserve));
    }
}
