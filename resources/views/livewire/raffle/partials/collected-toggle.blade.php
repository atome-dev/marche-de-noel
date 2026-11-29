{{-- Managers: mark a drawn prize as collected, or undo it. Expects $prize. --}}
@if ($prize->isCollected())
    <flux:button size="sm" variant="primary" color="green" icon="check" class="shrink-0" wire:click="toggleCollected({{ $prize->id }})"
        wire:confirm="{{ __('raffle.collected.undo_confirm', ['ticket' => $prize->winning_ticket]) }}"
        :title="__('raffle.collected.undo')">{{ __('raffle.collected.badge') }}</flux:button>
@else
    <flux:button size="sm" icon="hand-raised" class="shrink-0" wire:click="toggleCollected({{ $prize->id }})">{{ __('raffle.collected.mark') }}</flux:button>
@endif
