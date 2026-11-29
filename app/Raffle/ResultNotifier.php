<?php

namespace App\Raffle;

use App\Mail\RaffleResult;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the result of the draw to the volunteers who declared tickets, a few
 * at a time. Each person is marked as told once their mail is sent, so a
 * cut-off run neither repeats nor forgets anyone. Collected prizes are left
 * out; a winner whose prizes are all collected gets no mail.
 */
class ResultNotifier
{
    public function __construct(private Draw $draw) {}

    /**
     * Returns how many people were told the result.
     */
    public function run(int $limit): int
    {
        if (! $this->draw->isFinished()) {
            return 0;
        }

        $matcher = new TicketMatcher;
        $notified = 0;

        $users = User::query()
            ->whereHas('raffleTickets', fn ($query) => $query->whereNull('notified_at'))
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($users as $user) {
            $wins = $matcher->winsFor($user);
            // Prizes already collected are left out: their winners know.
            $pendingWins = $wins->reject(fn (array $win): bool => $win['prize']->isCollected())->values();

            try {
                if ($wins->isEmpty() || $pendingWins->isNotEmpty()) {
                    Mail::to($user)->send(new RaffleResult($user, $pendingWins));
                }
            } catch (Throwable $exception) {
                report($exception);

                continue;
            }

            $user->raffleTickets()->whereNull('notified_at')->update(['notified_at' => now()]);
            $notified++;
        }

        return $notified;
    }

    public function remaining(): int
    {
        return User::query()->whereHas('raffleTickets', fn ($query) => $query->whereNull('notified_at'))->count();
    }
}
