<?php

namespace App\Console\Commands;

use App\Events\BorrowReturned;
use App\Models\Borrow;
use App\Models\PendingNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('borrows:notify-returned {borrow}')]
#[Description('Queue the return confirmation email for a completed loan')]
class NotifyReturnedBorrow extends Command
{
    public function handle(): int
    {
        $borrowId = $this->argument('borrow');
        $borrow = Borrow::query()->find($borrowId);

        if ($borrow === null) {
            $this->error("Loan {$borrowId} was not found.");

            return self::FAILURE;
        }

        if ($borrow->returned_at === null) {
            $this->error("Loan {$borrowId} has not been returned.");

            return self::FAILURE;
        }

        $notification = PendingNotification::query()->firstOrCreate(
            ['deduplication_key' => 'returned-borrow-'.$borrow->getKey()],
            [
                'notification_type' => PendingNotification::TYPE_RETURNED_BORROW,
                'user_id' => $borrow->user_id,
                'borrow_id' => $borrow->getKey(),
                'status' => PendingNotification::STATUS_PENDING,
            ],
        );

        if ($notification->status !== PendingNotification::STATUS_PENDING) {
            $this->info('Queued 0 returned loan notification(s).');

            return self::SUCCESS;
        }

        $notification->update(['status' => PendingNotification::STATUS_QUEUED]);

        try {
            BorrowReturned::dispatch($borrow);
        } catch (Throwable $exception) {
            $notification->update(['status' => PendingNotification::STATUS_PENDING]);

            throw $exception;
        }

        $this->info('Queued 1 returned loan notification(s).');

        return self::SUCCESS;
    }
}
