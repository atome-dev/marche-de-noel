<?php

namespace App\Raffle;

use App\Models\RaffleDraw;
use App\Models\RafflePrize;
use App\Models\RaffleTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * End of the raffle draw, declared once by a raffle manager.
 */
class Draw
{
    public function isFinished(): bool
    {
        return RaffleDraw::query()->exists();
    }

    /**
     * Winning tickets that are not plain numbers: they would match no declared
     * ticket, so the draw cannot be finished while one remains.
     *
     * @return list<string>
     */
    public function invalidWinningTickets(): array
    {
        return RafflePrize::query()->whereNotNull('winning_ticket')->ordered()->pluck('winning_ticket')
            ->filter(fn (string $ticket): bool => TicketInput::normalize($ticket) === null)
            ->values()
            ->all();
    }

    /**
     * Returns false when the draw is already finished, no prize has a winning
     * ticket, or a winning ticket is not a plain number.
     */
    public function finish(User $by): bool
    {
        return DB::transaction(function () use ($by): bool {
            if (RaffleDraw::query()->lockForUpdate()->exists()
                || ! RafflePrize::query()->whereNotNull('winning_ticket')->exists()
                || $this->invalidWinningTickets() !== []) {
                return false;
            }

            RaffleDraw::create(['finished_at' => now(), 'finished_by' => $by->id]);

            return true;
        });
    }

    /**
     * People with declared tickets, and those already told the result.
     *
     * @return array{notified: int, total: int}
     */
    public function progress(): array
    {
        return [
            'notified' => RaffleTicket::query()->distinct()->count('user_id')
                - RaffleTicket::query()->whereNull('notified_at')->distinct()->count('user_id'),
            'total' => RaffleTicket::query()->distinct()->count('user_id'),
        ];
    }
}
