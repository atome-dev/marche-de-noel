<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\RaffleTicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Raffle tickets declared by a volunteer: a single ticket (first = last) or a range.
 *
 * @property int $id
 * @property int $user_id
 * @property int $first
 * @property int $last
 * @property CarbonImmutable|null $notified_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['user_id', 'first', 'last', 'notified_at'])]
class RaffleTicket extends Model
{
    /** @use HasFactory<RaffleTicketFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first' => 'integer',
            'last' => 'integer',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticketCount(): int
    {
        return $this->last - $this->first + 1;
    }

    public function covers(int $ticket): bool
    {
        return $ticket >= $this->first && $ticket <= $this->last;
    }
}
