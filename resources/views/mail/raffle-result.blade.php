<x-mail::message>
# {{ __('raffle.mail.greeting', ['first_name' => $user->first_name]) }}

@if ($wins->isNotEmpty())
{{ __('raffle.mail.winner_intro') }}

@foreach ($wins as $win)
- **{{ __('raffle.won.line', ['ticket' => $win['ticket'], 'label' => $win['prize']->label, 'number' => $win['prize']->displayNumber()]) }}**
@endforeach

@if (array_filter(config('raffle.collection', [])))
## {{ __('raffle.mail.collection_title') }}

@include('raffle.partials.collection')
@endif
@else
{{ __('raffle.mail.thanks_intro') }}
@endif

<x-mail::button :url="route('raffle.index')">
{{ __('raffle.mail.action') }}
</x-mail::button>

{{ __('registration.mail.salutation') }}<br>
{{ config('marche.name') }}
</x-mail::message>
