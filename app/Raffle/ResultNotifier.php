<?php

namespace App\Raffle;

use App\Mail\RaffleResult;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends the result of the draw to the volunteers who declared tickets, a few
 * at a time. Each person is marked as told once their mail is sent, so a
 * cut-off run neither repeats nor forgets anyone.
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
            try {
                Mail::to($user)->send(new RaffleResult($user, $matcher->winsFor($user)));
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
