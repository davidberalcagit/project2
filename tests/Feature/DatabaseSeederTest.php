<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Category;
use App\Models\Copie;
use App\Models\CopyStatus;
use App\Models\Library;
use App\Models\Opinion;
use App\Models\Reserve;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class);

it('rebuilds the same complete database with migrate fresh and DatabaseSeeder', function () {
    $this->travelTo(new DateTimeImmutable('2026-11-25 12:00:00'));

    $seedAndSnapshot = function (): array {
        $this->artisan('migrate:fresh', ['--seed' => true, '--force' => true])
            ->assertSuccessful();

        $reservations = Reserve::query()
            ->orderBy('id')
            ->get(['start_date', 'expiration_date']);

        $borrows = Borrow::query()
            ->orderBy('id')
            ->get(['loaned_at', 'deadline']);

        return [
            'categories' => [
                'count' => Category::query()->count(),
                'unique_names' => Category::query()->distinct()->count('name'),
            ],
            'authors' => [
                'count' => Author::query()->count(),
                'unique_names' => Author::query()->distinct()->count('name'),
            ],
            'users' => [
                'count' => User::query()->count(),
                'unique_emails' => User::query()->distinct()->count('email'),
            ],
            'books' => [
                'count' => Book::query()->count(),
                'unique_isbns' => Book::query()->distinct()->count('isbn'),
            ],
            'bookCopies' => Book::query()->withCount('copies')->orderBy('id')->pluck('copies_count')->all(),
            'libraries' => [
                'count' => Library::query()->count(),
                'copies_per_library' => Library::query()->withCount('copies')->orderBy('id')->pluck('copies_count')->all(),
            ],
            'copies' => [
                'count' => Copie::query()->count(),
                'status_counts' => CopyStatus::query()
                    ->withCount('copies')
                    ->orderBy('name')
                    ->pluck('copies_count', 'name')
                    ->all(),
            ],
            'borrows' => [
                'count' => $borrows->count(),
                'valid_loaned_dates' => $borrows->filter(
                    fn (Borrow $borrow): bool => Carbon::parse($borrow->loaned_at)->isBefore('2026-11-25'),
                )->count(),
                'valid_deadlines' => $borrows->filter(
                    fn (Borrow $borrow): bool => Carbon::parse($borrow->deadline)->isAfter('2026-11-25'),
                )->count(),
            ],
            'reserves' => [
                'count' => $reservations->count(),
                'valid_48_hour_windows' => $reservations->filter(
                    fn (Reserve $reserve): bool => $reserve->expiration_date->equalTo($reserve->start_date->copy()->addHours(48)),
                )->count(),
            ],
            'opinions' => [
                'count' => Opinion::query()->count(),
                'valid_ratings' => Opinion::query()->whereBetween('rating', [1, 5])->count(),
            ],
        ];
    };

    $firstSnapshot = $seedAndSnapshot();
    $secondSnapshot = $seedAndSnapshot();

    expect($secondSnapshot)->toBe($firstSnapshot)
        ->and($firstSnapshot['categories']['count'])->toBe(8)
        ->and($firstSnapshot['categories']['unique_names'])->toBe(8)
        ->and($firstSnapshot['authors']['count'])->toBe(8)
        ->and($firstSnapshot['authors']['unique_names'])->toBe(8)
        ->and($firstSnapshot['users']['count'])->toBe(6)
        ->and($firstSnapshot['users']['unique_emails'])->toBe(6)
        ->and($firstSnapshot['books']['count'])->toBe(14)
        ->and($firstSnapshot['books']['unique_isbns'])->toBe(14)
        ->and($firstSnapshot['bookCopies'])->toBe(array_fill(0, 14, 3))
        ->and($firstSnapshot['libraries']['count'])->toBe(14)
        ->and($firstSnapshot['libraries']['copies_per_library'])->toBe(array_fill(0, 14, 3))
        ->and($firstSnapshot['copies']['count'])->toBe(42)
        ->and(array_sum($firstSnapshot['copies']['status_counts']))->toBe(42)
        ->and($firstSnapshot['borrows']['count'])->toBe(14)
        ->and($firstSnapshot['borrows']['valid_loaned_dates'])->toBe(14)
        ->and($firstSnapshot['borrows']['valid_deadlines'])->toBe(14)
        ->and($firstSnapshot['reserves']['count'])->toBe(10)
        ->and($firstSnapshot['reserves']['valid_48_hour_windows'])->toBe(10)
        ->and($firstSnapshot['opinions']['count'])->toBe(28)
        ->and($firstSnapshot['opinions']['valid_ratings'])->toBe(28);
});
