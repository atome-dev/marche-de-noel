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
     * Returns false when the draw is already finished or no prize has a winning ticket.
     */
    public function finish(User $by): bool
    {
        return DB::transaction(function () use ($by): bool {
            if (RaffleDraw::query()->lockForUpdate()->exists()
                || ! RafflePrize::query()->whereNotNull('winning_ticket')->exists()) {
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
