<?php

namespace App\Raffle;

use App\Models\RafflePrize;
use Illuminate\Database\Eloquent\Collection;

/**
 * Drawn prizes sorted by winning ticket, for the results page and its PDF:
 * prizes waiting to be collected first, then the collected ones.
 */
class WinningTickets
{
    /**
     * Leading zeros are ignored by the search: « 421 » finds ticket « 0421 ».
     *
     * @param  Collection<int, RafflePrize>|null  $prizes
     * @return Collection<int, RafflePrize>
     */
    public function sorted(?Collection $prizes = null, string $search = ''): Collection
    {
        $search = self::normalize($search);

        return ($prizes ?? RafflePrize::query()->whereNotNull('winning_ticket')->get())
            ->filter(fn (RafflePrize $prize): bool => filled($prize->winning_ticket))
            ->filter(fn (RafflePrize $prize): bool => $search === ''
                || str_contains(self::normalize($prize->winning_ticket), $search))
            ->sort(fn (RafflePrize $a, RafflePrize $b): int => $a->isCollected() <=> $b->isCollected()
                ?: self::compare($a->winning_ticket, $b->winning_ticket))
            ->values();
    }

    private static function normalize(string $ticket): string
    {
        $ticket = mb_strtolower(trim($ticket));
        $withoutZeros = ltrim($ticket, '0');

        return $withoutZeros === '' && $ticket !== '' ? '0' : $withoutZeros;
    }

    /**
     * Numeric tickets in numeric order, then any other ticket in natural order.
     */
    private static function compare(string $a, string $b): int
    {
        if (ctype_digit($a) && ctype_digit($b)) {
            return [(int) $a, $a] <=> [(int) $b, $b];
        }

        return strnatcasecmp($a, $b);
    }
}
