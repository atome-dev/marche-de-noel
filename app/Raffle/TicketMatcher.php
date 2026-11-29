<?php

namespace App\Raffle;

use App\Models\RafflePrize;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Finds the prizes won by the tickets a volunteer declared. Winning tickets
 * are compared as numbers (« 0042 » = 42); a non numeric one matches nothing.
 * The prizes are loaded once per instance, so one instance serves a whole batch.
 */
class TicketMatcher
{
    /** @var array<int, list<RafflePrize>>|null prizes by winning ticket */
    private ?array $prizesByTicket = null;

    /**
     * @return Collection<int, array{prize: RafflePrize, ticket: int}> sorted by ticket
     */
    public function winsFor(User $user): Collection
    {
        $declarations = $user->raffleTickets()->get();

        return collect($this->prizesByTicket())
            ->filter(fn (array $prizes, int $ticket): bool => $declarations->contains->covers($ticket))
            ->sortKeys()
            ->flatMap(fn (array $prizes, int $ticket): array => array_map(
                fn (RafflePrize $prize): array => ['prize' => $prize, 'ticket' => $ticket],
                $prizes,
            ))
            ->values();
    }

    /**
     * @return array<int, list<RafflePrize>>
     */
    private function prizesByTicket(): array
    {
        if ($this->prizesByTicket === null) {
            $this->prizesByTicket = [];

            foreach (RafflePrize::query()->whereNotNull('winning_ticket')->ordered()->get() as $prize) {
                $ticket = TicketInput::normalize($prize->winning_ticket);

                if ($ticket !== null) {
                    $this->prizesByTicket[$ticket][] = $prize;
                }
            }
        }

        return $this->prizesByTicket;
    }
}
