<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The end of the raffle draw (a single row): the result mails go out after it.
 *
 * @property int $id
 * @property CarbonImmutable $finished_at
 * @property int|null $finished_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['finished_at', 'finished_by'])]
class RaffleDraw extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'finished_at' => 'datetime',
        ];
    }
}
