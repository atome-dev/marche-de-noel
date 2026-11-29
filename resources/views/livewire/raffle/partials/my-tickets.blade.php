{{-- Connected volunteers: the raffle tickets they declared to be told the result. --}}
<div class="space-y-3 rounded-2xl border border-brand-line bg-white p-4">
    <div>
        <flux:heading size="lg" level="2">{{ __('raffle.tickets.title') }}</flux:heading>
        <flux:text class="mt-1">{{ $this->isDrawFinished ? __('raffle.tickets.help_after_draw') : __('raffle.tickets.help') }}</flux:text>
    </div>

    <form wire:submit="addTicket" class="flex items-start gap-2">
        <div class="flex-1">
            <flux:input wire:model="ticketInput" icon="ticket" inputmode="numeric" autocomplete="off"
                :aria-label="__('raffle.tickets.label')" :placeholder="__('raffle.tickets.placeholder')" />
            <flux:error name="ticketInput" />
        </div>
        <flux:button type="submit" variant="primary" icon="plus">{{ __('raffle.tickets.add') }}</flux:button>
    </form>

    @if ($this->isDrawFinished && $this->myTickets->isNotEmpty() && $this->myWins->isEmpty())
        <flux:callout icon="heart" color="zinc" :text="__('raffle.tickets.no_win')" />
    @endif

    @if ($this->myTickets->isEmpty())
        <p class="text-sm text-zinc-500">{{ __('raffle.tickets.empty') }}</p>
    @else
        <ul class="divide-y divide-brand-line">
            @foreach ($this->myTickets as $ticket)
                <li class="flex items-center gap-3 py-2" wire:key="my-ticket-{{ $ticket->id }}">
                    <span class="font-semibold tabular-nums">
                        {{ $ticket->ticketCount() === 1 ? $ticket->first : __('raffle.tickets.range', ['first' => $ticket->first, 'last' => $ticket->last]) }}
                    </span>
                    @if ($ticket->ticketCount() > 1)
                        <span class="text-sm text-zinc-500">{{ trans_choice('raffle.tickets.count', $ticket->ticketCount(), ['count' => $ticket->ticketCount()]) }}</span>
                    @endif
                    <flux:button size="sm" variant="ghost" icon="x-mark" class="ms-auto" wire:click="removeTicket({{ $ticket->id }})" :aria-label="__('raffle.tickets.remove')" />
                </li>
            @endforeach
        </ul>
    @endif
</div>
