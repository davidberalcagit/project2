<?php

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Copie;
use App\Models\Library;
use App\Models\PendingNotification;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Tests\Support\RecoverableMailTransport;
use Tests\TestCase;

uses(TestCase::class, DatabaseMigrations::class);

it('returns a loan through the librarian action and recovers a failed queued confirmation without duplicates', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-12-04 12:00:00'));
    $this->seed(RolePermissionSeeder::class);
    config()->set('queue.default', 'sync');

    $librarian = User::factory()->create();
    $librarian->assignRole('Bibliotecario');
    $library = Library::factory()->create();
    $librarian->library()->associate($library)->save();
    $borrower = User::factory()->create(['email' => 'borrower@example.test']);
    $copy = Copie::factory()
        ->for(Book::factory()->create(['title' => 'El regreso de los libros']), 'book')
        ->for($library)
        ->available()
        ->create();
    $borrow = Borrow::factory()
        ->for($borrower)
        ->for($copy, 'copy')
        ->create();

    config()->set('queue.default', 'database');
    config()->set('mail.default', 'recoverable-test');
    config()->set('mail.mailers.recoverable-test', ['transport' => 'recoverable-test']);
    $registerRecoverableTransport = static function (MailManager $mailManager): void {
        $mailManager->extend(
            'recoverable-test',
            fn (array $config): RecoverableMailTransport => new RecoverableMailTransport,
        );
    };
    $this->app->resolving('mail.manager', $registerRecoverableTransport);
    $registerRecoverableTransport($this->app->make('mail.manager'));
    Mail::purge();
    RecoverableMailTransport::reset(fail: true);

    $this->actingAs($librarian)
        ->post(route('librarian.borrows.complete', $borrow))
        ->assertRedirect(route('librarian.dashboard'))
        ->assertSessionHas('status', 'La devolución del préstamo se ha registrado.');

    expect($borrow->fresh()->returned_at)->not->toBeNull();
    $this->assertDatabaseHas('pending_notifications', [
        'notification_type' => PendingNotification::TYPE_RETURNED_BORROW,
        'deduplication_key' => 'returned-borrow-'.$borrow->id,
        'user_id' => $borrower->id,
        'borrow_id' => $borrow->id,
        'status' => PendingNotification::STATUS_QUEUED,
    ]);
    $this->assertDatabaseCount('jobs', 1);

    $this->artisan('queue:work', [
        'connection' => 'database',
        '--once' => true,
        '--queue' => 'default',
    ])->assertSuccessful();
    $this->travel(11)->seconds();
    $this->artisan('queue:work', [
        'connection' => 'database',
        '--once' => true,
        '--queue' => 'default',
    ])->assertSuccessful();
    $this->travel(31)->seconds();
    $this->artisan('queue:work', [
        'connection' => 'database',
        '--once' => true,
        '--queue' => 'default',
    ])->assertSuccessful();

    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 1);
    $this->assertDatabaseHas('pending_notifications', [
        'deduplication_key' => 'returned-borrow-'.$borrow->id,
        'status' => PendingNotification::STATUS_PENDING,
    ]);

    $this->artisan('queue:retry', ['id' => ['all']])
        ->expectsOutputToContain('Pushing failed queue jobs back onto the queue.')
        ->assertSuccessful();
    $this->assertDatabaseCount('failed_jobs', 0);
    $this->assertDatabaseCount('jobs', 1);

    RecoverableMailTransport::reset();
    $this->artisan('queue:work', [
        'connection' => 'database',
        '--once' => true,
        '--queue' => 'default',
    ])->assertSuccessful();

    $this->assertDatabaseHas('pending_notifications', [
        'deduplication_key' => 'returned-borrow-'.$borrow->id,
        'status' => PendingNotification::STATUS_SENT,
    ]);
    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 0);
    expect(RecoverableMailTransport::$sentMessages)->toHaveCount(1);
    $sentEmail = RecoverableMailTransport::$sentMessages[0]->getOriginalMessage();
    expect($sentEmail->getTo()[0]->getAddress())->toBe('borrower@example.test')
        ->and($sentEmail->getSubject())->toBe('Devolución registrada - BibloBook')
        ->and($sentEmail->getHtmlBody())->toContain('El regreso de los libros');

    $this->artisan('borrows:notify-returned', ['borrow' => $borrow->id])
        ->assertSuccessful()
        ->expectsOutput('Queued 0 returned loan notification(s).');
    $this->assertDatabaseCount('jobs', 0);
    expect(RecoverableMailTransport::$sentMessages)->toHaveCount(1);
});
