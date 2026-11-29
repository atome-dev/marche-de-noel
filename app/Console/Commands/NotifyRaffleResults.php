<?php

namespace App\Console\Commands;

use App\Raffle\ResultNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('marche:raffle-notify {--limit= : Nombre maximal de courriels envoyés}')]
#[Description('Envoie le résultat de la tombola aux participants, par lots, après la fin du tirage')]
class NotifyRaffleResults extends Command
{
    public function handle(ResultNotifier $notifier): int
    {
        $limit = max(1, (int) ($this->option('limit') ?? config('marche.raffle.notify_batch')));

        $notified = $notifier->run($limit);

        $this->info(__('commands.raffle_notify.done', ['notified' => $notified, 'remaining' => $notifier->remaining()]));

        return self::SUCCESS;
    }
}
