<?php

namespace App\Console\Commands;

use App\Events\ReservationExpired;
use App\Models\PendingNotification;
use App\Models\Reserve;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

#[Signature('reserves:notify-expired {reserve?}')]
#[Description('Queue one expiration email for each expired reservation')]
class NotifyExpiredReservations extends Command
{
    public function handle(): int
    {
        $reserveId = $this->argument('reserve');

        if ($reserveId !== null && ! Reserve::query()->whereKey($reserveId)->exists()) {
            $this->error("Reservation {$reserveId} was not found.");

            return self::FAILURE;
        }

        $reservations = Reserve::query()
            ->where('expiration_date', '<=', now())
            ->when($reserveId !== null, fn ($query) => $query->whereKey($reserveId));

        if ($reserveId !== null && ! $reservations->exists()) {
            $this->error("Reservation {$reserveId} has not expired.");

            return self::FAILURE;
        }

        $queuedNotificationCount = 0;

        $reservations
            ->with('user')
            ->orderBy('id')
            ->chunkById(100, function (Collection $reserves) use (&$queuedNotificationCount): void {
                foreach ($reserves as $reserve) {
                    $notification = PendingNotification::query()->firstOrCreate(
                        ['deduplication_key' => 'expired-reservation-'.$reserve->getKey()],
                        [
                            'notification_type' => PendingNotification::TYPE_EXPIRED_RESERVATION,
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
                        ReservationExpired::dispatch($reserve);
                    } catch (Throwable $exception) {
                        $notification->update(['status' => PendingNotification::STATUS_PENDING]);

                        throw $exception;
                    }

                    $queuedNotificationCount++;
                }
            });

        $this->info("Queued {$queuedNotificationCount} expired reservation notification(s).");

        return self::SUCCESS;
    }
}
