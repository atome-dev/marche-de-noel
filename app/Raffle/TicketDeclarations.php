<?php

namespace App\Raffle;

use App\Models\RaffleTicket;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Raffle tickets a volunteer declares to be told the result of the draw.
 */
class TicketDeclarations
{
    /**
     * @throws ValidationException on the « ticket » key
     */
    public function add(User $user, string $input): RaffleTicket
    {
        [$first, $last] = TicketInput::parse($input);

        $alreadyCovered = $user->raffleTickets()
            ->where('first', '<=', $first)
            ->where('last', '>=', $last)
            ->exists();

        if ($alreadyCovered) {
            throw ValidationException::withMessages(['ticket' => __('raffle.tickets.errors.already')]);
        }

        return $user->raffleTickets()->create(['first' => $first, 'last' => $last]);
    }
}
