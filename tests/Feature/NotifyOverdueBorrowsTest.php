<?php

use App\Jobs\SendBorrowOverdueEmail;
use App\Mail\BorrowOverdueMail;
use App\Models\Borrow;
use App\Models\PendingNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

it('queues and sends a notice for a selected active overdue loan only once', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-11-01 12:00:00'));
    $borrow = Borrow::factory()->create(['deadline' => '2026-11-02']);
    $this->travelTo(new DateTimeImmutable('2026-11-03 12:00:00'));
    DB::table('borrows')->where('id', $borrow->id)->update(['deadline' => '2026-11-02']);
    $borrow->refresh()->markAsOverdue();

    Queue::fake([SendBorrowOverdueEmail::class]);
    Mail::fake();
    Log::spy();

    $this->artisan('borrows:notify-overdue', ['borrow' => $borrow->id])
        ->assertSuccessful()
        ->expectsOutput('Queued 1 overdue loan notification(s).');

    Log::shouldHaveReceived('info')->once()->with(
        'Overdue loan email notification queued.',
        ['borrow_id' => $borrow->id, 'user_id' => $borrow->user_id],
    );
    Queue::assertPushed(SendBorrowOverdueEmail::class, fn (SendBorrowOverdueEmail $job): bool => $job->borrow->is($borrow));
    Queue::assertPushed(SendBorrowOverdueEmail::class, 1);
    $this->assertDatabaseHas('pending_notifications', [
        'deduplication_key' => 'overdue-borrow-'.$borrow->id,
        'status' => PendingNotification::STATUS_QUEUED,
    ]);

    Queue::pushed(SendBorrowOverdueEmail::class)->first()->handle();
    Mail::assertSent(BorrowOverdueMail::class, fn (BorrowOverdueMail $mail): bool => $mail->hasTo($borrow->user->email));
    $this->assertDatabaseHas('pending_notifications', [
        'deduplication_key' => 'overdue-borrow-'.$borrow->id,
        'status' => PendingNotification::STATUS_SENT,
    ]);

    $this->artisan('borrows:notify-overdue', ['borrow' => $borrow->id])
        ->assertSuccessful()
        ->expectsOutput('Queued 0 overdue loan notification(s).');
    Queue::assertPushed(SendBorrowOverdueEmail::class, 1);
});

it('fails when the requested loan does not exist', function (): void {
    $this->artisan('borrows:notify-overdue', ['borrow' => 999999])
        ->expectsOutput('Loan 999999 was not found.')
        ->assertExitCode(1);
});

it('fails when the requested loan is not overdue', function (): void {
    $borrow = Borrow::factory()->create();

    $this->artisan('borrows:notify-overdue', ['borrow' => $borrow->id])
        ->expectsOutput("Loan {$borrow->id} is not an active overdue loan.")
        ->assertExitCode(1);
});
