<?php

use App\Enums\StandType;
use App\Livewire\Raffle\Index;
use App\Models\RaffleDraw;
use App\Models\RafflePrize;
use App\Models\RaffleTicket;
use App\Models\Stand;
use App\Models\User;
use App\Raffle\Draw;
use Livewire\Livewire;

function drawManager(): User
{
    $manager = User::factory()->create();
    Stand::factory()->create(['type' => StandType::Raffle])->managers()->attach($manager);

    return $manager;
}

beforeEach(function () {
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 3, 'winning_ticket' => '105']);
});

test('only raffle managers and admins can finish the draw', function (Closure $user, bool $allowed) {
    if ($actor = $user()) {
        $this->actingAs($actor);
    }

    $response = Livewire::test(Index::class)->call('finishDraw');

    $allowed ? $response->assertOk() : $response->assertForbidden();
    expect(app(Draw::class)->isFinished())->toBe($allowed);
})->with([
    'guest' => [fn () => null, false],
    'volunteer' => [fn () => User::factory()->create(), false],
    'raffle manager' => [fn () => drawManager(), true],
    'admin' => [fn () => User::factory()->admin()->create(), true],
]);

test('the draw cannot be finished without any winning ticket', function () {
    RafflePrize::query()->update(['winning_ticket' => null]);
    $this->actingAs(drawManager());

    Livewire::test(Index::class)->call('finishDraw');

    expect(RaffleDraw::count())->toBe(0);
});

test('finishing twice creates a single draw', function () {
    $manager = drawManager();
    $this->actingAs($manager);

    Livewire::test(Index::class)->call('finishDraw')->call('finishDraw');
    expect(app(Draw::class)->finish($manager))->toBeFalse()
        ->and(RaffleDraw::count())->toBe(1)
        ->and(RaffleDraw::first()->finished_by)->toBe($manager->id);
});

test('declarations stay open after the draw and show the result at once', function () {
    config(['raffle.collection.place' => 'Salle des fêtes de l’école']);
    $winner = User::factory()->create();
    app(Draw::class)->finish(drawManager());

    $this->actingAs($winner);
    $component = Livewire::test(Index::class)->set('ticketInput', '100-110')->call('addTicket')->assertHasNoErrors();

    expect($component->html())->toContain(__('raffle.won.title'))
        ->toContain(e(config('raffle.collection.place')))
        ->toContain(__('raffle.won.line', ['ticket' => 105, 'label' => 'Vélo', 'number' => 3]))
        ->and($winner->raffleTickets()->first()->notified_at)->not->toBeNull();

    $component->call('removeTicket', $winner->raffleTickets()->first()->id);
    expect($winner->raffleTickets()->count())->toBe(0);

    $this->actingAs(User::factory()->create());
    Livewire::test(Index::class)->set('ticketInput', '7')->call('addTicket')
        ->assertSee(__('raffle.tickets.no_win'))->assertDontSee(__('raffle.won.title'));
});

test('declarations made before the draw wait for the result mail', function () {
    $this->actingAs(User::factory()->create());
    Livewire::test(Index::class)->set('ticketInput', '105')->call('addTicket')
        ->assertDontSee(__('raffle.tickets.no_win'))->assertDontSee(__('raffle.won.title'));

    expect(RaffleTicket::first()->notified_at)->toBeNull();
});

test('managers see the notification progress', function () {
    RaffleTicket::factory()->count(2)->create();
    $this->actingAs(drawManager());

    Livewire::test(Index::class)
        ->assertSee(__('raffle.draw.finish'))
        ->call('finishDraw')
        ->assertDontSee(__('raffle.draw.finish'))
        ->assertSee(__('raffle.draw.progress', ['notified' => 0, 'total' => 2]));
});

test('the finish button waits for at least one participant', function () {
    $this->actingAs(drawManager());

    Livewire::test(Index::class)->assertDontSee(__('raffle.draw.finish'))->assertSee(__('raffle.draw.waiting'));

    RaffleTicket::factory()->create();

    Livewire::test(Index::class)->assertSee(__('raffle.draw.finish'));
});

test('the draw is refused while a winning ticket is not a plain number', function () {
    RaffleTicket::factory()->create();
    RafflePrize::factory()->create(['label' => 'Livre', 'number' => 4, 'winning_ticket' => 'B42']);
    $this->actingAs(drawManager());

    Livewire::test(Index::class)
        ->assertSee(__('raffle.draw.invalid_tickets', ['tickets' => 'B42']))
        ->assertDontSee(__('raffle.draw.finish'))
        ->call('finishDraw');

    expect(app(Draw::class)->isFinished())->toBeFalse();
});

test('the collection box is hidden when no collection details are set', function () {
    config(['raffle.collection' => ['place' => '', 'when' => '', 'details' => '']]);
    RaffleTicket::factory()->range(105, 105)->create(['user_id' => ($winner = User::factory()->create())->id]);
    app(Draw::class)->finish(drawManager());
    $this->actingAs($winner);

    Livewire::test(Index::class)->assertSee(__('raffle.won.title'))->assertDontSee(__('raffle.mail.collection_title'));
});
