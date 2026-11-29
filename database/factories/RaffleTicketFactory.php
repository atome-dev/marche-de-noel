<?php

namespace Database\Factories;

use App\Models\RaffleTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RaffleTicket>
 */
class RaffleTicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $first = fake()->numberBetween(1, 900);

        return [
            'user_id' => User::factory(),
            'first' => $first,
            'last' => $first,
        ];
    }

    public function range(int $first, int $last): static
    {
        return $this->state(['first' => $first, 'last' => $last]);
    }
}
