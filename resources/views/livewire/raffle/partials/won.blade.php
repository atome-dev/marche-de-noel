{{-- After the draw: the prizes won by the connected volunteer. --}}
<div class="space-y-3 rounded-2xl border-2 border-green-600 bg-green-50 p-4">
    <flux:heading size="xl" level="2" class="flex items-center gap-2 text-green-800">
        <flux:icon name="trophy" />
        {{ __('raffle.won.title') }}
    </flux:heading>

    <ul class="space-y-2">
        @foreach ($this->myWins as $win)
            <li class="flex items-start gap-2" wire:key="won-{{ $win['prize']->id }}">
                <flux:icon name="gift" variant="mini" class="mt-0.5 shrink-0 text-green-700" />
                <div class="min-w-0 flex-1">
                    <span class="font-semibold">{{ __('raffle.won.line', ['ticket' => $win['ticket'], 'label' => $win['prize']->label, 'number' => $win['prize']->displayNumber()]) }}</span>
                    @if ($win['prize']->isCollected())
                        <flux:badge size="sm" color="zinc" icon="check" class="ms-1">{{ __('raffle.collected.badge') }}</flux:badge>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>

    @if (array_filter(config('raffle.collection', [])))
        <div class="rounded-xl bg-white p-3 text-sm">
            <p class="mb-1 font-semibold">{{ __('raffle.mail.collection_title') }}</p>
            @include('raffle.partials.collection')
        </div>
    @endif
</div>
