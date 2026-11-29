<?php

use App\Mail\RaffleResult;
use App\Models\RafflePrize;
use App\Models\RaffleTicket;
use App\Models\User;
use App\Raffle\Draw;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 3, 'winning_ticket' => '0105']);
    config(['raffle.collection.place' => 'Salle des fêtes de l’école']);
});

function finishDraw(): void
{
    app(Draw::class)->finish(User::factory()->admin()->create());
}

test('nothing is sent before the draw is finished', function () {
    Mail::fake();
    RaffleTicket::factory()->range(105, 105)->create();

    $this->artisan('marche:raffle-notify')->assertSuccessful();

    Mail::assertNothingSent();
    expect(RaffleTicket::first()->notified_at)->toBeNull();
});

test('winners and other participants each receive one result mail', function () {
    Mail::fake();
    $winner = RaffleTicket::factory()->range(100, 110)->create()->user;
    $other = RaffleTicket::factory()->range(7, 7)->create()->user;
    finishDraw();

    $this->artisan('marche:raffle-notify')->assertSuccessful();

    Mail::assertSentCount(2);
    Mail::assertSent(RaffleResult::class, function (RaffleResult $mail) use ($winner): bool {
        $html = $mail->render();

        return $mail->hasTo($winner->email)
            && $mail->envelope()->subject === __('raffle.mail.subject_winner', ['name' => config('marche.name')])
            && str_contains($html, 'Vélo')
            && str_contains($html, 'Salle des fêtes de l’école');
    });
    Mail::assertSent(RaffleResult::class, fn (RaffleResult $mail): bool => $mail->hasTo($other->email)
        && $mail->envelope()->subject === __('raffle.mail.subject_thanks', ['name' => config('marche.name')]));
    expect(RaffleTicket::whereNull('notified_at')->count())->toBe(0);
});

test('collected prizes are left out of the result mail', function () {
    Mail::fake();
    RafflePrize::factory()->create(['label' => 'Panier garni', 'number' => 1, 'winning_ticket' => '106', 'collected_at' => now()]);
    $winner = RaffleTicket::factory()->range(100, 110)->create()->user;
    finishDraw();

    $this->artisan('marche:raffle-notify')->assertSuccessful();

    Mail::assertSent(RaffleResult::class, function (RaffleResult $mail) use ($winner): bool {
        $html = $mail->render();

        return $mail->hasTo($winner->email) && str_contains($html, 'Vélo') && ! str_contains($html, 'Panier garni');
    });
});

test('a winner whose prizes are all collected receives no mail', function () {
    Mail::fake();
    RafflePrize::query()->update(['collected_at' => now()]);
    $ticket = RaffleTicket::factory()->range(105, 105)->create();
    finishDraw();

    $this->artisan('marche:raffle-notify')->assertSuccessful();

    Mail::assertNothingSent();
    expect($ticket->fresh()->notified_at)->not->toBeNull();
});

test('the mail has no collection section when no collection details are set', function () {
    Mail::fake();
    config(['raffle.collection' => ['place' => '', 'when' => '', 'details' => '']]);
    RaffleTicket::factory()->range(105, 105)->create();
    finishDraw();

    $this->artisan('marche:raffle-notify')->assertSuccessful();

    Mail::assertSent(RaffleResult::class, fn (RaffleResult $mail): bool => ! str_contains($mail->render(), __('raffle.mail.collection_title')));
});

test('a person with several declarations receives a single mail', function () {
    Mail::fake();
    $user = User::factory()->create();
    RaffleTicket::factory()->for($user)->range(1, 10)->create();
    RaffleTicket::factory()->for($user)->range(105, 105)->create();
    finishDraw();

    $this->artisan('marche:raffle-notify')->assertSuccessful();

    Mail::assertSentCount(1);
});

test('a person is never notified twice', function () {
    Mail::fake();
    RaffleTicket::factory()->count(2)->create();
    finishDraw();

    $this->artisan('marche:raffle-notify')->assertSuccessful();
    $this->artisan('marche:raffle-notify')->assertSuccessful();

    Mail::assertSentCount(2);
});

test('the batch limit is respected', function () {
    Mail::fake();
    RaffleTicket::factory()->count(3)->create();
    finishDraw();

    $this->artisan('marche:raffle-notify', ['--limit' => 2])->assertSuccessful();
    Mail::assertSentCount(2);

    $this->artisan('marche:raffle-notify', ['--limit' => 2])->assertSuccessful();
    Mail::assertSentCount(3);
});

test('a failing address is retried later without blocking the others', function () {
    $failing = RaffleTicket::factory()->create()->user;
    $fine = RaffleTicket::factory()->create()->user;
    finishDraw();

    Event::listen(MessageSending::class, function (MessageSending $event) use ($failing): void {
        if ($event->message->getTo()[0]->getAddress() === $failing->email) {
            throw new RuntimeException('Mailjet refused the message.');
        }
    });

    $this->artisan('marche:raffle-notify')->assertSuccessful();

    expect($fine->raffleTickets()->first()->notified_at)->not->toBeNull()
        ->and($failing->raffleTickets()->first()->notified_at)->toBeNull();
});

test('a deleted account is not notified', function () {
    Mail::fake();
    $user = RaffleTicket::factory()->create()->user;
    finishDraw();
    $user->delete();

    $this->artisan('marche:raffle-notify')->assertSuccessful();

    Mail::assertNothingSent();
});

test('the command is scheduled every minute', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (ScheduledEvent $event): bool => str_contains($event->command ?? '', 'marche:raffle-notify'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->expiresAt)->toBe(10);
});
