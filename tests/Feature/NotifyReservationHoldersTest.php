<?php

use App\Jobs\SendReservationAvailableEmail;
use App\Mail\ReservationAvailableMail;
use App\Models\Copie;
use App\Models\PendingNotification;
use App\Models\Reserve;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

it('queues and sends a notice to the holder of an active reservation on an available copy', function (): void {
    $copy = Copie::factory()->available()->create();
    $reserve = Reserve::factory()->for($copy, 'copy')->create();

    Queue::fake([SendReservationAvailableEmail::class]);
    Mail::fake();
    Log::spy();

    $this->artisan('reserves:notify-holders', ['copy' => $copy->id])
        ->assertSuccessful()
        ->expectsOutput('Queued 1 reservation-holder notification(s).');

    Queue::assertPushed(SendReservationAvailableEmail::class, fn (SendReservationAvailableEmail $job): bool => $job->reserve->is($reserve));
    Queue::assertPushed(SendReservationAvailableEmail::class, 1);
    $this->assertDatabaseHas('pending_notifications', [
        'deduplication_key' => 'available-reservation-'.$reserve->id,
        'status' => PendingNotification::STATUS_QUEUED,
    ]);

    Queue::pushed(SendReservationAvailableEmail::class)->first()->handle();
    Mail::assertSent(ReservationAvailableMail::class, function (ReservationAvailableMail $mail): bool {
        $mail->assertSeeInHtml('El ejemplar reservado está disponible');

        return true;
    });
    $this->assertDatabaseHas('pending_notifications', [
        'deduplication_key' => 'available-reservation-'.$reserve->id,
        'status' => PendingNotification::STATUS_SENT,
    ]);

    $this->artisan('reserves:notify-holders', ['copy' => $copy->id])
        ->assertSuccessful()
        ->expectsOutput('Queued 0 reservation-holder notification(s).');
    Queue::assertPushed(SendReservationAvailableEmail::class, 1);

    Log::shouldHaveReceived('info')->once()->with(
        'Reservation-holder email notification queued.',
        [
            'copy_id' => $copy->id,
            'reservation_id' => $reserve->id,
            'user_id' => $reserve->user_id,
        ],
    );
});

it('fails when the requested copy does not exist', function (): void {
    $this->artisan('reserves:notify-holders', ['copy' => 999999])
        ->expectsOutput('Copy 999999 was not found.')
        ->assertExitCode(1);
});
