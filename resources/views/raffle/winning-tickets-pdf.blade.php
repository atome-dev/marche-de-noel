<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('raffle.winners.title') }}</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: {{ $rowCount > 35 ? 7.5 : 9 }}px; line-height: 1.2; color: #1b1814; }
        h1 { font-size: 16px; margin: 0 0 2px; color: #1d4851; }
        p { margin: 0 0 10px; color: #575045; }
        table.columns { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.columns > tbody > tr > td { vertical-align: top; padding: 0 5px; }
        table.list { width: 100%; border-collapse: collapse; }
        table.list td { border-bottom: 1px solid #e4dfd3; padding: 2px 3px; vertical-align: top; }
        td.ticket { width: 34px; font-weight: bold; white-space: nowrap; color: #1d4851; }
        tr.collected td { color: #8a8274; }
        span.number { color: #8a8274; white-space: nowrap; }
    </style>
</head>
<body>
    <h1>{{ config('marche.name') }} — {{ __('raffle.winners.title') }}</h1>
    <p>{{ __('planning.print_page.printed_on', ['date' => now()->locale(app()->getLocale())->translatedFormat('j F Y')]) }}</p>

    <table class="columns">
        <tbody>
            <tr>
                @foreach ($columns as $column)
                    <td>
                        <table class="list">
                            <tbody>
                                @foreach ($column as $prize)
                                    <tr @class(['collected' => $prize->isCollected()])>
                                        <td class="ticket">{{ $prize->winning_ticket }}</td>
                                        <td>{{ $prize->label }} <span class="number">({{ __('raffle.pdf.number', ['number' => $prize->displayNumber()]) }}@if ($prize->isCollected()), {{ __('raffle.pdf.collected') }}@endif)</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>
</body>
</html>
