<?php

namespace App\Http\Controllers\Raffle;

use App\Http\Controllers\Controller;
use App\Raffle\WinningTickets;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/**
 * Public PDF of the winning tickets, sorted by ticket number, on one page.
 */
class ExportWinningTickets extends Controller
{
    public function __invoke(WinningTickets $tickets): Response
    {
        $prizes = $tickets->sorted();
        $columnCount = $prizes->count() > 30 ? 3 : 2;
        $rowCount = max(1, (int) ceil($prizes->count() / $columnCount));

        return Pdf::loadView('raffle.winning-tickets-pdf', [
            'columns' => $prizes->chunk($rowCount)->pad($columnCount, collect()),
            'rowCount' => $rowCount,
        ])
            ->setPaper('a4', 'portrait')
            ->download('tombola-tickets-gagnants-'.now()->format('Y-m-d').'.pdf');
    }
}
