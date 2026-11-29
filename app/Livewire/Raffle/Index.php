<?php

namespace App\Livewire\Raffle;

use App\Models\RafflePrize;
use App\Models\RaffleTicket;
use App\Raffle\Draw;
use App\Raffle\PrizeList;
use App\Raffle\TicketDeclarations;
use App\Raffle\TicketMatcher;
use App\Raffle\WinningTickets;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Raffle prizes: public results page, the raffle managers edit the list.
 *
 * @property-read Collection<int, RafflePrize> $prizes
 * @property-read Collection<int, RafflePrize> $winningPrizes
 * @property-read bool $hasWinningTickets
 * @property-read bool $isValidated
 * @property-read bool $canManage
 * @property-read Collection<int, RaffleTicket> $myTickets
 * @property-read bool $isDrawFinished
 * @property-read array{notified: int, total: int}|null $drawProgress
 * @property-read \Illuminate\Support\Collection<int, array{prize: RafflePrize, ticket: int}> $myWins
 */
class Index extends Component
{
    public string $label = '';

    public string $ticketSearch = '';

    public string $ticketInput = '';

    /**
     * A volunteer declares a ticket or a range of tickets, at any time.
     */
    public function addTicket(TicketDeclarations $declarations): void
    {
        abort_unless(auth()->check(), 403);

        $this->resetErrorBag('ticketInput');

        try {
            $declarations->add(auth()->user(), $this->ticketInput);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['ticketInput' => $exception->errors()['ticket'] ?? []]);
        }

        $this->reset('ticketInput');
        unset($this->myTickets, $this->myWins);

        if ($this->isDrawFinished && $this->myWins->isNotEmpty()) {
            Flux::toast(variant: 'success', text: __('raffle.won.title'));
        }
    }

    /**
     * The raffle managers declare the draw finished: the result mails go out.
     */
    public function finishDraw(Draw $draw): void
    {
        $this->authorize('manage-raffle');

        if ($draw->finish(auth()->user())) {
            Flux::toast(variant: 'success', text: __('raffle.draw.toasts.finished'));
        }

        unset($this->isDrawFinished, $this->drawProgress);
    }

    public function removeTicket(int $ticketId): void
    {
        abort_unless(auth()->check(), 403);

        auth()->user()->raffleTickets()->findOrFail($ticketId)->delete();

        unset($this->myTickets, $this->myWins);
    }

    public function add(PrizeList $list): void
    {
        $this->authorize('manage-raffle');

        $validated = $this->validate(['label' => ['required', 'string', 'max:255']]);

        $list->add(trim($validated['label']));

        $this->reset('label');
        $this->refreshList();
    }

    public function rename(int $prizeId, string $label): void
    {
        $this->authorize('manage-raffle');

        $validated = Validator::make(['label' => trim($label)], [
            'label' => ['required', 'string', 'max:255'],
        ])->validate();

        RafflePrize::findOrFail($prizeId)->update($validated);

        $this->refreshList();

        Flux::toast(variant: 'success', text: __('raffle.toasts.saved'));
    }

    /**
     * Drag and drop: the position is the zero-based index in the list.
     */
    public function reorder(int $prizeId, int $position, PrizeList $list): void
    {
        $this->authorize('manage-raffle');

        $list->move(RafflePrize::findOrFail($prizeId), $position + 1);

        $this->refreshList();
    }

    public function moveUp(int $prizeId, PrizeList $list): void
    {
        $this->authorize('manage-raffle');

        $prize = RafflePrize::findOrFail($prizeId);
        $list->move($prize, $prize->position - 1);

        $this->refreshList();
    }

    public function moveDown(int $prizeId, PrizeList $list): void
    {
        $this->authorize('manage-raffle');

        $prize = RafflePrize::findOrFail($prizeId);
        $list->move($prize, $prize->position + 1);

        $this->refreshList();
    }

    public function delete(int $prizeId, PrizeList $list): void
    {
        $this->authorize('manage-raffle');

        $list->delete(RafflePrize::findOrFail($prizeId));

        $this->refreshList();
    }

    /**
     * Freeze the prize numbers before the draw.
     */
    public function validateList(PrizeList $list): void
    {
        $this->authorize('manage-raffle');

        if ($list->validate()) {
            Flux::toast(variant: 'success', text: __('raffle.toasts.validated'));
        }

        $this->refreshList();
    }

    public function saveTicket(int $prizeId, string $ticket, PrizeList $list): void
    {
        $this->authorize('manage-raffle');

        abort_unless($list->isValidated(), 403);

        $validated = Validator::make(['winning_ticket' => trim($ticket)], [
            'winning_ticket' => ['nullable', 'string', 'max:50'],
        ])->validate();

        RafflePrize::findOrFail($prizeId)->update([
            'winning_ticket' => filled($validated['winning_ticket']) ? $validated['winning_ticket'] : null,
            ...(filled($validated['winning_ticket']) ? [] : ['collected_at' => null]),
        ]);

        $this->refreshList();

        Flux::toast(variant: 'success', text: __('raffle.toasts.saved'));
    }

    /**
     * Mark a drawn prize as collected by its winner, or undo it.
     */
    public function toggleCollected(int $prizeId): void
    {
        $this->authorize('manage-raffle');

        $prize = RafflePrize::findOrFail($prizeId);

        abort_if(blank($prize->winning_ticket), 403);

        $prize->update(['collected_at' => $prize->isCollected() ? null : now()]);

        $this->refreshList();
    }

    /**
     * @return Collection<int, RafflePrize>
     */
    #[Computed]
    public function prizes(): Collection
    {
        return RafflePrize::query()->ordered()->get();
    }

    /**
     * Drawn prizes sorted by winning ticket, filtered by the ticket search.
     *
     * @return Collection<int, RafflePrize>
     */
    #[Computed]
    public function winningPrizes(): Collection
    {
        return app(WinningTickets::class)->sorted($this->prizes, $this->ticketSearch);
    }

    #[Computed]
    public function hasWinningTickets(): bool
    {
        return $this->prizes->contains(fn (RafflePrize $prize): bool => filled($prize->winning_ticket));
    }

    /**
     * @return Collection<int, RaffleTicket>
     */
    #[Computed]
    public function myTickets(): Collection
    {
        return auth()->user()?->raffleTickets()->orderBy('first')->orderBy('last')->get() ?? new Collection;
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{prize: RafflePrize, ticket: int}>
     */
    #[Computed]
    public function myWins(): \Illuminate\Support\Collection
    {
        return auth()->check() ? app(TicketMatcher::class)->winsFor(auth()->user()) : collect();
    }

    #[Computed]
    public function isDrawFinished(): bool
    {
        return app(Draw::class)->isFinished();
    }

    /**
     * @return array{notified: int, total: int}|null
     */
    #[Computed]
    public function drawProgress(): ?array
    {
        return $this->isDrawFinished ? app(Draw::class)->progress() : null;
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function invalidWinningTickets(): array
    {
        return app(Draw::class)->invalidWinningTickets();
    }

    /**
     * People who declared tickets, announced before the draw is finished.
     */
    #[Computed]
    public function participantCount(): int
    {
        return RaffleTicket::query()->distinct()->count('user_id');
    }

    #[Computed]
    public function isValidated(): bool
    {
        return app(PrizeList::class)->isValidated();
    }

    #[Computed]
    public function canManage(): bool
    {
        return Gate::allows('manage-raffle');
    }

    public function render(): View
    {
        return view('livewire.raffle.index')
            ->layout(auth()->check() ? 'layouts::app' : 'layouts::public')
            ->title(__('raffle.title'));
    }

    private function refreshList(): void
    {
        unset($this->prizes, $this->isValidated, $this->winningPrizes, $this->hasWinningTickets, $this->myWins, $this->invalidWinningTickets);
    }
}
