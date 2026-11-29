<?php

use App\Enums\StandType;
use App\Livewire\Raffle\Index;
use App\Models\RaffleDraw;
use App\Models\RafflePrize;
use App\Models\RaffleTicket;
use App\Models\Stand;
use App\Models\User;
use App\Raffle\Draw;
use App\Raffle\PrizeList;
use App\Raffle\WinningTickets;
use Livewire\Livewire;

function raffleManager(): User
{
    $manager = User::factory()->create();
    Stand::factory()->create(['type' => StandType::Raffle])->managers()->attach($manager);

    return $manager;
}

/** @return array<int, string> label by displayed number */
function prizeNumbers(): array
{
    return RafflePrize::query()->ordered()->get()
        ->mapWithKeys(fn (RafflePrize $prize) => [$prize->displayNumber() => $prize->label])
        ->all();
}

test('guests see the prizes and winning tickets without logging in', function () {
    RafflePrize::factory()->create(['label' => 'Panier garni', 'number' => 1, 'winning_ticket' => '0421']);

    $this->get(route('raffle.index'))
        ->assertOk()
        ->assertSee('Panier garni')
        ->assertSee('Ticket 0421')
        ->assertSee(__('auth_pages.login.submit'))
        ->assertDontSee(__('raffle.form.add'));
});

test('guests cannot edit the prizes', function () {
    $prize = RafflePrize::factory()->create(['label' => 'Panier garni', 'number' => 1]);

    Livewire::test(Index::class)->set('label', 'Vélo')->call('add')->assertForbidden();
    Livewire::test(Index::class)->call('rename', $prize->id, 'Vélo')->assertForbidden();
    Livewire::test(Index::class)->call('saveTicket', $prize->id, '12')->assertForbidden();

    expect(RafflePrize::count())->toBe(1)
        ->and($prize->refresh()->label)->toBe('Panier garni');
});

test('every volunteer sees the prizes and winning tickets but cannot edit them', function () {
    RafflePrize::factory()->create(['label' => 'Panier garni', 'number' => 1, 'winning_ticket' => '0421']);

    $this->actingAs(User::factory()->create());

    Livewire::test(Index::class)
        ->assertSee('Panier garni')
        ->assertSee('0421')
        ->assertDontSee(__('raffle.form.add'))
        ->call('add')
        ->assertForbidden();
});

test('only raffle managers and administrators can edit the prizes', function (Closure $user, bool $allowed) {
    $prize = RafflePrize::factory()->create(['number' => 1]);

    $this->actingAs($user());

    foreach ([['rename', $prize->id, 'Autre'], ['validateList'], ['saveTicket', $prize->id, '12'], ['moveUp', $prize->id], ['reorder', $prize->id, 0], ['delete', $prize->id]] as $call) {
        $response = Livewire::test(Index::class)->call(...$call);

        $allowed ? $response->assertOk() : $response->assertForbidden();
    }
})->with([
    'volunteer' => [fn () => User::factory()->create(), false],
    'manager of another stand' => [function () {
        $user = User::factory()->create();
        Stand::factory()->create(['type' => StandType::Generic])->managers()->attach($user);

        return $user;
    }, false],
    'raffle manager' => [fn () => raffleManager(), true],
    'administrator' => [fn () => User::factory()->admin()->create(), true],
]);

test('a new prize takes the last rank of a draft list', function () {
    $this->actingAs(raffleManager());

    Livewire::test(Index::class)
        ->set('label', '  Panier garni ')->call('add')
        ->set('label', 'Livre')->call('add')
        ->assertHasNoErrors()
        ->assertSet('label', '');

    expect(prizeNumbers())->toBe([1 => 'Panier garni', 2 => 'Livre']);
});

test('a prize needs a label', function () {
    $this->actingAs(raffleManager());

    Livewire::test(Index::class)->set('label', '')->call('add')->assertHasErrors('label');

    expect(RafflePrize::count())->toBe(0)
        ->and(RaffleTicket::count())->toBe(0)
        ->and(RaffleDraw::count())->toBe(0);
});

test('moving a prize renumbers the draft list', function () {
    $this->actingAs(raffleManager());
    [$a, $b, $c] = collect(['A', 'B', 'C'])->map(fn (string $label) => app(PrizeList::class)->add($label))->all();

    Livewire::test(Index::class)->call('moveUp', $c->id);
    expect(prizeNumbers())->toBe([1 => 'A', 2 => 'C', 3 => 'B']);

    Livewire::test(Index::class)->call('moveDown', $a->id);
    expect(prizeNumbers())->toBe([1 => 'C', 2 => 'A', 3 => 'B']);

    // Drag and drop sends a zero-based index.
    Livewire::test(Index::class)->call('reorder', $b->id, 0);
    expect(prizeNumbers())->toBe([1 => 'B', 2 => 'C', 3 => 'A']);

    // Moving past the ends keeps the list consistent.
    Livewire::test(Index::class)->call('moveUp', $b->id)->call('moveDown', $a->id);
    expect(prizeNumbers())->toBe([1 => 'B', 2 => 'C', 3 => 'A']);
});

test('deleting a draft prize closes the gap', function () {
    $this->actingAs(raffleManager());
    [, $b] = collect(['A', 'B', 'C'])->map(fn (string $label) => app(PrizeList::class)->add($label))->all();

    Livewire::test(Index::class)->call('delete', $b->id);

    expect(prizeNumbers())->toBe([1 => 'A', 2 => 'C']);
});

test('validating the list freezes the numbers', function () {
    $this->actingAs(raffleManager());
    [$a, , $c] = collect(['A', 'B', 'C'])->map(fn (string $label) => app(PrizeList::class)->add($label))->all();

    Livewire::test(Index::class)
        ->call('validateList')
        ->assertSee(__('raffle.validated.badge'))
        ->call('moveUp', $c->id)
        ->call('reorder', $c->id, 0);

    expect(RafflePrize::query()->ordered()->pluck('number', 'label')->all())->toBe(['A' => 1, 'B' => 2, 'C' => 3]);

    // New prizes take the next numbers, and a deleted number is never reused.
    Livewire::test(Index::class)->set('label', 'D')->call('add')->call('delete', $a->id)->set('label', 'E')->call('add');

    expect(RafflePrize::query()->ordered()->pluck('number', 'label')->all())->toBe(['B' => 2, 'C' => 3, 'D' => 4, 'E' => 5]);
});

test('an empty list cannot be validated', function () {
    $this->actingAs(raffleManager());

    Livewire::test(Index::class)->call('validateList');

    expect(app(PrizeList::class)->isValidated())->toBeFalse()
        ->and(app(PrizeList::class)->add('A')->number)->toBeNull();
});

test('winning tickets are entered once the list is validated', function () {
    $this->actingAs(raffleManager());
    $prize = app(PrizeList::class)->add('A');

    Livewire::test(Index::class)->call('saveTicket', $prize->id, '0421')->assertForbidden();
    expect($prize->refresh()->winning_ticket)->toBeNull();

    Livewire::test(Index::class)->call('validateList')->call('saveTicket', $prize->id, ' 0421 ');
    expect($prize->refresh()->winning_ticket)->toBe('0421');

    Livewire::test(Index::class)->call('saveTicket', $prize->id, '');
    expect($prize->refresh()->winning_ticket)->toBeNull();
});

test('winning tickets are listed by ticket number', function () {
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 1, 'winning_ticket' => '120']);
    RafflePrize::factory()->create(['label' => 'Livre', 'number' => 2, 'winning_ticket' => '0042']);
    RafflePrize::factory()->create(['label' => 'Bougie', 'number' => 3, 'winning_ticket' => '9']);
    RafflePrize::factory()->create(['label' => 'Pas tiré', 'number' => 4]);

    $this->actingAs(User::factory()->create());

    $component = Livewire::test(Index::class)->assertSeeInOrder([__('raffle.winners.title'), 'Ticket 9', 'Ticket 0042', 'Ticket 120']);

    expect($component->instance()->winningPrizes->pluck('label')->all())->toBe(['Bougie', 'Livre', 'Vélo']);
});

test('a winning ticket can be searched by number, ignoring leading zeros', function () {
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 1, 'winning_ticket' => '120']);
    RafflePrize::factory()->create(['label' => 'Livre', 'number' => 2, 'winning_ticket' => '0042']);

    $this->actingAs(User::factory()->create());

    $component = Livewire::test(Index::class)->set('ticketSearch', ' 42 ');
    expect($component->instance()->winningPrizes->pluck('label')->all())->toBe(['Livre']);

    $component->set('ticketSearch', '00120');
    expect($component->instance()->winningPrizes->pluck('label')->all())->toBe(['Vélo']);

    $component->set('ticketSearch', '777')->assertSee(__('raffle.winners.not_found', ['ticket' => '777']));
});

test('anyone can download the winning tickets as a pdf sorted by ticket number', function () {
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 1, 'winning_ticket' => '120']);
    RafflePrize::factory()->create(['label' => 'Livre', 'number' => 2, 'winning_ticket' => '0042']);
    RafflePrize::factory()->create(['label' => 'Pas tiré', 'number' => 3]);

    $this->get(route('raffle.index'))->assertSee(route('raffle.winners.pdf'));

    $response = $this->get(route('raffle.winners.pdf'));

    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');

    $html = view('raffle.winning-tickets-pdf', [
        'columns' => collect([app(WinningTickets::class)->sorted()]),
        'rowCount' => 2,
    ])->render();
    expect($html)->toContain('Livre')->not->toContain('Pas tiré')
        ->and(strpos($html, '0042'))->toBeLessThan(strpos($html, '120'));
});

test('raffle managers mark drawn prizes as collected, and can undo it', function () {
    $this->actingAs(raffleManager());
    $drawn = RafflePrize::factory()->create(['number' => 1, 'winning_ticket' => '12']);
    $notDrawn = RafflePrize::factory()->create(['number' => 2]);

    Livewire::test(Index::class)->call('toggleCollected', $drawn->id);
    expect($drawn->refresh()->isCollected())->toBeTrue();

    Livewire::test(Index::class)->call('toggleCollected', $drawn->id);
    expect($drawn->refresh()->isCollected())->toBeFalse();

    Livewire::test(Index::class)->call('toggleCollected', $notDrawn->id)->assertForbidden();
});

test('volunteers and guests cannot mark a prize as collected', function () {
    $prize = RafflePrize::factory()->create(['number' => 1, 'winning_ticket' => '12']);

    Livewire::test(Index::class)->call('toggleCollected', $prize->id)->assertForbidden();

    $this->actingAs(User::factory()->create());
    Livewire::test(Index::class)->call('toggleCollected', $prize->id)->assertForbidden();

    expect($prize->refresh()->isCollected())->toBeFalse();
});

test('clearing the winning ticket clears the collection', function () {
    $this->actingAs(raffleManager());
    $prize = app(PrizeList::class)->add('A');

    Livewire::test(Index::class)->call('validateList')->call('saveTicket', $prize->id, '12')
        ->call('toggleCollected', $prize->id)->call('saveTicket', $prize->id, '');

    expect($prize->refresh()->collected_at)->toBeNull();
});

test('collected prizes come after the prizes waiting to be collected', function () {
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 1, 'winning_ticket' => '5', 'collected_at' => now()]);
    RafflePrize::factory()->create(['label' => 'Livre', 'number' => 2, 'winning_ticket' => '80']);
    RafflePrize::factory()->create(['label' => 'Bougie', 'number' => 3, 'winning_ticket' => '30']);

    $this->actingAs(User::factory()->create());

    Livewire::test(Index::class)
        ->assertSeeInOrder(['Ticket 30', 'Ticket 80', 'Ticket 5', __('raffle.collected.badge')]);

    expect(app(WinningTickets::class)->sorted()->pluck('label')->all())->toBe(['Bougie', 'Livre', 'Vélo']);
});

test('the winning tickets block is hidden before the draw', function () {
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 1]);

    $this->actingAs(User::factory()->create());

    Livewire::test(Index::class)->assertDontSee(__('raffle.winners.title'));
});

test('a prize can be renamed at any time', function () {
    $this->actingAs(raffleManager());
    $prize = app(PrizeList::class)->add('Panier');

    Livewire::test(Index::class)->call('validateList')->call('rename', $prize->id, 'Panier garni');

    expect($prize->refresh()->label)->toBe('Panier garni')
        ->and($prize->number)->toBe(1);
});

test('the purge deletes the prizes, the declared tickets and the draw', function () {
    RafflePrize::factory()->count(2)->create(['winning_ticket' => '12']);
    RaffleTicket::factory()->count(2)->create();
    app(Draw::class)->finish(User::factory()->create());

    $this->artisan('marche:purge')
        ->expectsQuestion(__('commands.purge.confirm', ['word' => __('commands.purge.word')]), __('commands.purge.word'))
        ->assertSuccessful();

    expect(RafflePrize::count())->toBe(0)
        ->and(RaffleTicket::count())->toBe(0)
        ->and(RaffleDraw::count())->toBe(0);
});
