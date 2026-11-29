<?php

namespace App\Console\Commands;

use App\Events\BorrowOverdue;
use App\Models\Borrow;
use App\Models\PendingNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('borrows:notify-overdue {borrow?}')]
#[Description('Queue emails for overdue loans')]
class NotifyOverdueBorrows extends Command
{
    public function handle(): int
    {
        $borrowId = $this->argument('borrow');

        if ($borrowId !== null && ! Borrow::query()->whereKey($borrowId)->exists()) {
            $this->error("Loan {$borrowId} was not found.");

            return self::FAILURE;
        }

        $overdueBorrows = Borrow::query()
            ->overdue()
            ->whereHas('borrowStatus', fn (Builder $query) => $query->where('name', 'Overdue'))
            ->when($borrowId !== null, fn (Builder $query) => $query->whereKey($borrowId));

        if ($borrowId !== null && ! $overdueBorrows->exists()) {
            $this->error("Loan {$borrowId} is not an active overdue loan.");

            return self::FAILURE;
        }

        $queuedNotificationCount = 0;

        $overdueBorrows
            ->orderBy('id')
            ->chunkById(100, function (Collection $borrows) use (&$queuedNotificationCount): void {
                foreach ($borrows as $borrow) {
                    $notification = PendingNotification::query()->firstOrCreate(
                        ['deduplication_key' => 'overdue-borrow-'.$borrow->getKey()],
                        [
                            'notification_type' => PendingNotification::TYPE_OVERDUE_BORROW,
                            'user_id' => $borrow->user_id,
                            'borrow_id' => $borrow->getKey(),
                            'status' => PendingNotification::STATUS_PENDING,
                        ],
                    );

                    if ($notification->status !== PendingNotification::STATUS_PENDING) {
                        continue;
                    }

                    $notification->update(['status' => PendingNotification::STATUS_QUEUED]);

                    try {
                        BorrowOverdue::dispatch($borrow);
                    } catch (Throwable $exception) {
                        $notification->update(['status' => PendingNotification::STATUS_PENDING]);

                        throw $exception;
                    }

                    Log::info('Overdue loan email notification queued.', [
                        'borrow_id' => $borrow->getKey(),
                        'user_id' => $borrow->user_id,
                    ]);

                    $queuedNotificationCount++;
                }
            });

        $this->info("Queued {$queuedNotificationCount} overdue loan notification(s).");

        return self::SUCCESS;
    }
}
