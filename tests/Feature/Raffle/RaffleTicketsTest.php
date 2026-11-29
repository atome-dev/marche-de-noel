<?php

use App\Livewire\Raffle\Index;
use App\Models\RaffleTicket;
use App\Models\User;
use Livewire\Livewire;

test('guests do not see the my tickets block and cannot add tickets', function () {
    $this->get(route('raffle.index'))->assertOk()->assertDontSee(__('raffle.tickets.title'));

    Livewire::test(Index::class)->set('ticketInput', '42')->call('addTicket')->assertForbidden();

    expect(RaffleTicket::count())->toBe(0);
});

test('a volunteer declares a number and a range', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test(Index::class)
        ->assertSee(__('raffle.tickets.title'))
        ->set('ticketInput', '0042')->call('addTicket')
        ->assertHasNoErrors()
        ->assertSet('ticketInput', '')
        ->set('ticketInput', '101 à 110')->call('addTicket');

    expect($component->html())->toContain('101 → 110')->toContain(trans_choice('raffle.tickets.count', 10, ['count' => 10]));

    expect($user->raffleTickets()->orderBy('first')->get(['first', 'last'])->toArray())
        ->toBe([['first' => 42, 'last' => 42], ['first' => 101, 'last' => 110]]);
});

test('an invalid entry shows an error', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(Index::class)
        ->set('ticketInput', 'abc')->call('addTicket')
        ->assertHasErrors(['ticketInput' => __('raffle.tickets.errors.invalid')]);

    expect(RaffleTicket::count())->toBe(0);
});

test('a range already covered by the same person is refused, another person may declare it', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(Index::class)
        ->set('ticketInput', '101-110')->call('addTicket')
        ->set('ticketInput', '105')->call('addTicket')
        ->assertHasErrors(['ticketInput' => __('raffle.tickets.errors.already')])
        ->set('ticketInput', '105-112')->call('addTicket')
        ->assertHasNoErrors();

    $this->actingAs(User::factory()->create());
    Livewire::test(Index::class)->set('ticketInput', '105')->call('addTicket')->assertHasNoErrors();

    expect(RaffleTicket::count())->toBe(3);
});

test('a volunteer only sees and removes their own tickets', function () {
    $other = RaffleTicket::factory()->range(777, 777)->create();
    $user = User::factory()->create();
    $mine = RaffleTicket::factory()->for($user)->range(12, 12)->create();
    $this->actingAs($user);

    Livewire::test(Index::class)->assertDontSee('777')->call('removeTicket', $other->id)->assertNotFound();
    expect($other->fresh())->not->toBeNull();

    Livewire::test(Index::class)->call('removeTicket', $mine->id);
    expect($mine->fresh())->toBeNull();
});

test('the ticket field opens a full keyboard so that ranges can be typed on a phone', function () {
    $this->actingAs(User::factory()->create());

    expect(Livewire::test(Index::class)->html())->not->toContain('inputmode="numeric"');
});
