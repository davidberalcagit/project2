<?php

use App\Events\BorrowCreated;
use App\Events\BorrowOverdue;
use App\Events\BorrowReturned;
use App\Events\ReservationCreated;
use App\Events\ReservationExpired;
use App\Jobs\SendBorrowCreatedEmail;
use App\Jobs\SendBorrowOverdueEmail;
use App\Jobs\SendBorrowReturnedEmail;
use App\Jobs\SendReservationCreatedEmail;
use App\Jobs\SendReservationExpiredEmail;
use App\Mail\BorrowCreatedMail;
use App\Mail\BorrowOverdueMail;
use App\Mail\BorrowReturnedMail;
use App\Mail\ReservationCreatedMail;
use App\Mail\ReservationExpiredMail;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Copie;
use App\Models\Library;
use App\Models\Reserve;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

it('dispatches five domain events through queued email jobs and sends the matching communications', function (): void {
    $user = (new User)->forceFill([
        'id' => 72,
        'name' => 'Lector BibloBook',
        'email' => 'lector@example.test',
    ]);
    $book = (new Book)->forceFill(['id' => 83, 'title' => 'La biblioteca de medianoche']);
    $library = (new Library)->forceFill(['id' => 94, 'name' => 'Biblioteca Central']);
    $copy = (new Copie)->forceFill(['id' => 105]);
    $copy->setRelation('book', $book);
    $copy->setRelation('library', $library);

    $reserve = (new Reserve)->forceFill([
        'id' => 116,
        'user_id' => $user->id,
        'copy_id' => $copy->id,
        'start_date' => now(),
        'expiration_date' => now()->addHours(48),
    ]);
    $reserve->setRelation('user', $user);
    $reserve->setRelation('copy', $copy);

    $expiredReserve = (new Reserve)->forceFill([
        'id' => 117,
        'user_id' => $user->id,
        'copy_id' => $copy->id,
        'start_date' => now()->subDays(3),
        'expiration_date' => now()->subDays(1),
    ]);
    $expiredReserve->setRelation('user', $user);
    $expiredReserve->setRelation('copy', $copy);

    $createdBorrow = (new Borrow)->forceFill([
        'id' => 128,
        'user_id' => $user->id,
        'copy_id' => $copy->id,
        'deadline' => now()->addDays(14)->toDateString(),
        'loaned_at' => now(),
    ]);
    $createdBorrow->setRelation('user', $user);
    $createdBorrow->setRelation('copy', $copy);

    $overdueBorrow = (new Borrow)->forceFill([
        'id' => 129,
        'user_id' => $user->id,
        'copy_id' => $copy->id,
        'deadline' => now()->subDay()->toDateString(),
        'loaned_at' => now()->subDays(15),
    ]);
    $overdueBorrow->setRelation('user', $user);
    $overdueBorrow->setRelation('copy', $copy);

    $returnedBorrow = (new Borrow)->forceFill([
        'id' => 130,
        'user_id' => $user->id,
        'copy_id' => $copy->id,
        'deadline' => now()->subDay()->toDateString(),
        'loaned_at' => now()->subDays(15),
        'returned_at' => now(),
    ]);
    $returnedBorrow->setRelation('user', $user);
    $returnedBorrow->setRelation('copy', $copy);

    Queue::fake([
        SendReservationCreatedEmail::class,
        SendReservationExpiredEmail::class,
        SendBorrowCreatedEmail::class,
        SendBorrowOverdueEmail::class,
        SendBorrowReturnedEmail::class,
    ]);
    Mail::fake();

    ReservationCreated::dispatch($reserve);
    ReservationExpired::dispatch($expiredReserve);
    BorrowCreated::dispatch($createdBorrow);
    BorrowOverdue::dispatch($overdueBorrow);
    BorrowReturned::dispatch($returnedBorrow);

    Queue::assertPushed(SendReservationCreatedEmail::class, fn (SendReservationCreatedEmail $job): bool => $job->reserve->is($reserve));
    Queue::assertPushed(SendReservationCreatedEmail::class, 1);
    Queue::assertPushed(SendReservationExpiredEmail::class, fn (SendReservationExpiredEmail $job): bool => $job->reserve->is($expiredReserve));
    Queue::assertPushed(SendReservationExpiredEmail::class, 1);
    Queue::assertPushed(SendBorrowCreatedEmail::class, fn (SendBorrowCreatedEmail $job): bool => $job->borrow->is($createdBorrow));
    Queue::assertPushed(SendBorrowCreatedEmail::class, 1);
    Queue::assertPushed(SendBorrowOverdueEmail::class, fn (SendBorrowOverdueEmail $job): bool => $job->borrow->is($overdueBorrow));
    Queue::assertPushed(SendBorrowOverdueEmail::class, 1);
    Queue::assertPushed(SendBorrowReturnedEmail::class, fn (SendBorrowReturnedEmail $job): bool => $job->borrow->is($returnedBorrow));
    Queue::assertPushed(SendBorrowReturnedEmail::class, 1);

    Queue::pushed(SendReservationCreatedEmail::class)->first()->handle();
    Queue::pushed(SendReservationExpiredEmail::class)->first()->handle();
    Queue::pushed(SendBorrowCreatedEmail::class)->first()->handle();
    Queue::pushed(SendBorrowOverdueEmail::class)->first()->handle();
    Queue::pushed(SendBorrowReturnedEmail::class)->first()->handle();

    Mail::assertSent(ReservationCreatedMail::class, function (ReservationCreatedMail $mail): bool {
        $mail->assertSeeInHtml('Tienes 48 horas');
        $mail->assertSeeInHtml('La biblioteca de medianoche');

        return true;
    });
    Mail::assertSent(ReservationExpiredMail::class, function (ReservationExpiredMail $mail): bool {
        $mail->assertSeeInHtml('Tu reserva ha caducado');

        return true;
    });
    Mail::assertSent(BorrowCreatedMail::class, function (BorrowCreatedMail $mail): bool {
        $mail->assertSeeInHtml('Préstamo registrado');
        $mail->assertSeeInHtml('Biblioteca Central');

        return true;
    });
    Mail::assertSent(BorrowOverdueMail::class, function (BorrowOverdueMail $mail): bool {
        $mail->assertSeeInHtml('Tienes un préstamo vencido');

        return true;
    });
    Mail::assertSent(BorrowReturnedMail::class, function (BorrowReturnedMail $mail): bool {
        $mail->assertSeeInHtml('Devolución completada');

        return true;
    });
});

it('queues an expiration email only once for a reservation past its deadline', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-11-27 12:00:00'));
    $reserve = Reserve::factory()->create([
        'start_date' => now()->subDays(3),
        'expiration_date' => now()->subDay(),
    ]);
    Queue::fake([SendReservationExpiredEmail::class]);
    Mail::fake();

    $this->artisan('reserves:notify-expired')
        ->assertSuccessful()
        ->expectsOutput('Queued 1 expired reservation notification(s).');
    $this->assertDatabaseHas('pending_notifications', [
        'notification_type' => 'expired_reservation',
        'deduplication_key' => 'expired-reservation-'.$reserve->id,
        'reserve_id' => $reserve->id,
        'user_id' => $reserve->user_id,
        'status' => 'queued',
    ]);
    Queue::assertPushed(SendReservationExpiredEmail::class, 1);

    Queue::pushed(SendReservationExpiredEmail::class)->first()->handle();
    Mail::assertSent(ReservationExpiredMail::class, fn (ReservationExpiredMail $mail): bool => $mail->hasTo($reserve->user->email));
    $this->assertDatabaseHas('pending_notifications', [
        'deduplication_key' => 'expired-reservation-'.$reserve->id,
        'status' => 'sent',
    ]);

    $this->artisan('reserves:notify-expired')
        ->assertSuccessful()
        ->expectsOutput('Queued 0 expired reservation notification(s).');
    Queue::assertPushed(SendReservationExpiredEmail::class, 1);
});

it('processes a database-queued email job with the Laravel queue worker', function (): void {
    config()->set('queue.default', 'database');
    config()->set('mail.default', 'array');

    $user = User::factory()->create(['email' => 'queue-reader@example.test']);
    $copy = Copie::factory()
        ->for(Book::factory()->create(['title' => 'La cola de BibloBook']), 'book')
        ->available()
        ->create();
    $borrow = Borrow::factory()
        ->for($user)
        ->for($copy, 'copy')
        ->create();

    SendBorrowCreatedEmail::dispatch($borrow);

    $this->assertDatabaseCount('jobs', 1);

    $this->artisan('queue:work', [
        'connection' => 'database',
        '--once' => true,
        '--queue' => 'default',
    ])->assertSuccessful();

    $this->assertDatabaseCount('jobs', 0);

    $mailTransport = Mail::mailer()->getSymfonyTransport();

    expect($mailTransport)->toBeInstanceOf(ArrayTransport::class);
    $sentMessages = $mailTransport->messages();

    expect($sentMessages)->toHaveCount(1);
    $sentEmail = $sentMessages->first()->getOriginalMessage();

    expect($sentEmail->getTo()[0]->getAddress())->toBe('queue-reader@example.test')
        ->and($sentEmail->getSubject())->toBe('Préstamo registrado - BibloBook')
        ->and($sentEmail->getHtmlBody())->toContain('La cola de BibloBook');
});
