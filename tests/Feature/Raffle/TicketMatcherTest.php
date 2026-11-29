<?php

use App\Models\RafflePrize;
use App\Models\RaffleTicket;
use App\Models\User;
use App\Raffle\TicketMatcher;

/** @return array<int, array{0: string, 1: int}> [prize label, ticket] */
function winsOf(User $user): array
{
    return (new TicketMatcher)->winsFor($user)
        ->map(fn (array $win) => [$win['prize']->label, $win['ticket']])
        ->all();
}

test('a declared single ticket matches a winning ticket with leading zeros', function () {
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 1, 'winning_ticket' => '0042']);
    $user = RaffleTicket::factory()->range(42, 42)->create()->user;

    expect(winsOf($user))->toBe([['Vélo', 42]]);
});

test('a range matches every winning ticket inside it, sorted by ticket', function () {
    RafflePrize::factory()->create(['label' => 'Livre', 'number' => 1, 'winning_ticket' => '110']);
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 2, 'winning_ticket' => '101']);
    RafflePrize::factory()->create(['label' => 'Bougie', 'number' => 3, 'winning_ticket' => '111']);
    $user = RaffleTicket::factory()->range(101, 110)->create()->user;

    expect(winsOf($user))->toBe([['Vélo', 101], ['Livre', 110]]);
});

test('a non numeric winning ticket never matches', function () {
    RafflePrize::factory()->create(['number' => 1, 'winning_ticket' => 'A-42']);
    $user = RaffleTicket::factory()->range(42, 42)->create()->user;

    expect(winsOf($user))->toBe([]);
});

test('two people declaring the same ticket both win', function () {
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 1, 'winning_ticket' => '7']);
    $first = RaffleTicket::factory()->range(7, 7)->create()->user;
    $second = RaffleTicket::factory()->range(1, 10)->create()->user;

    expect(winsOf($first))->toBe([['Vélo', 7]])
        ->and(winsOf($second))->toBe([['Vélo', 7]]);
});

test('overlapping declarations of one person count a prize once', function () {
    RafflePrize::factory()->create(['label' => 'Vélo', 'number' => 1, 'winning_ticket' => '7']);
    $user = User::factory()->create();
    RaffleTicket::factory()->for($user)->range(1, 10)->create();
    RaffleTicket::factory()->for($user)->range(5, 20)->create();

    expect(winsOf($user))->toBe([['Vélo', 7]]);
});

test('prizes without winning ticket are ignored', function () {
    RafflePrize::factory()->create(['number' => 1]);
    $user = RaffleTicket::factory()->range(1, 500)->create()->user;

    expect(winsOf($user))->toBe([]);
});
