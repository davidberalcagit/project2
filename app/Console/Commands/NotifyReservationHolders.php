<?php

namespace App\Console\Commands;

use App\Jobs\SendReservationAvailableEmail;
use App\Models\Copie;
use App\Models\PendingNotification;
use App\Models\Reserve;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('reserves:notify-holders {copy?}')]
#[Description('Queue emails for holders of available reserved copies')]
class NotifyReservationHolders extends Command
{
    public function handle(): int
    {
        $copyId = $this->argument('copy');

        if ($copyId !== null && ! Copie::query()->whereKey($copyId)->exists()) {
            $this->error("Copy {$copyId} was not found.");

            return self::FAILURE;
        }

        $activeReservations = Reserve::query()
            ->where('start_date', '<=', now())
            ->where('expiration_date', '>', now())
            ->whereHas('copy', function (Builder $query): void {
                $query->whereDoesntHave('borrows', fn (Builder $borrowQuery) => $borrowQuery->whereNull('returned_at'));
            })
            ->when($copyId !== null, fn (Builder $query) => $query->where('copy_id', $copyId));

        $queuedNotificationCount = 0;

        $activeReservations
            ->orderBy('id')
            ->chunkById(100, function (Collection $reserves) use (&$queuedNotificationCount): void {
                foreach ($reserves as $reserve) {
                    $notification = PendingNotification::query()->firstOrCreate(
                        ['deduplication_key' => 'available-reservation-'.$reserve->getKey()],
                        [
                            'notification_type' => PendingNotification::TYPE_AVAILABLE_RESERVATION,
                            'user_id' => $reserve->user_id,
                            'reserve_id' => $reserve->getKey(),
                            'status' => PendingNotification::STATUS_PENDING,
                        ],
                    );

                    if ($notification->status !== PendingNotification::STATUS_PENDING) {
                        continue;
                    }

                    $notification->update(['status' => PendingNotification::STATUS_QUEUED]);

                    try {
                        SendReservationAvailableEmail::dispatch($reserve);
                    } catch (Throwable $exception) {
                        $notification->update(['status' => PendingNotification::STATUS_PENDING]);

                        throw $exception;
                    }

                    Log::info('Reservation-holder email notification queued.', [
                        'copy_id' => $reserve->copy_id,
                        'reservation_id' => $reserve->getKey(),
                        'user_id' => $reserve->user_id,
                    ]);

                    $queuedNotificationCount++;
                }
            });

        $this->info("Queued {$queuedNotificationCount} reservation-holder notification(s).");

        return self::SUCCESS;
    }
}
