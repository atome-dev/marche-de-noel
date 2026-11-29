<?php

namespace App\Raffle;

use Illuminate\Validation\ValidationException;

/**
 * Reads what a volunteer types to declare raffle tickets: « 42 » or a range
 * such as « 101-110 » or « 101 à 110 ». Numbers only, leading zeros ignored.
 */
class TicketInput
{
    public const MAX_RANGE = 500;

    /**
     * @return array{0: int, 1: int} first and last ticket
     *
     * @throws ValidationException on the « ticket » key
     */
    public static function parse(string $input): array
    {
        $input = trim($input);

        if (preg_match('/^(\d{1,9})$/u', $input, $matches)) {
            $first = $last = (int) $matches[1];
        } elseif (preg_match('/^(\d{1,9})\s*(?:[-–—]|à|a)\s*(\d{1,9})$/iu', $input, $matches)) {
            [$first, $last] = [(int) $matches[1], (int) $matches[2]];
        } else {
            throw self::error(__('raffle.tickets.errors.invalid'));
        }

        if ($first > $last) {
            throw self::error(__('raffle.tickets.errors.order'));
        }

        if ($last - $first + 1 > self::MAX_RANGE) {
            throw self::error(__('raffle.tickets.errors.too_many', ['max' => self::MAX_RANGE]));
        }

        return [$first, $last];
    }

    /**
     * A ticket number as an integer, or null when it is not made of digits only.
     */
    public static function normalize(string $ticket): ?int
    {
        $ticket = trim($ticket);

        return preg_match('/^\d{1,9}$/', $ticket) ? (int) $ticket : null;
    }

    private static function error(string $message): ValidationException
    {
        return ValidationException::withMessages(['ticket' => $message]);
    }
}
