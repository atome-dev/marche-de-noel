<?php

use App\Raffle\TicketInput;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

test('a single number, leading zeros ignored', function () {
    expect(TicketInput::parse(' 0042 '))->toBe([42, 42]);
});

test('ranges in several spellings', function (string $input) {
    expect(TicketInput::parse($input))->toBe([101, 110]);
})->with(['101-110', '101 - 110', '101–110', '101 à 110', '101 a 110', '101 À 110']);

test('invalid input is refused', function (string $input) {
    expect(fn () => TicketInput::parse($input))->toThrow(ValidationException::class);
})->with(['', '   ', 'abc', '110-101', '1-501', '-5', '12-', 'A-042', '4.5']);

test('a range of 500 tickets is accepted', function () {
    expect(TicketInput::parse('1-500'))->toBe([1, 500]);
});

test('errors are reported on the ticket key with a readable message', function () {
    try {
        TicketInput::parse('1-501');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toBe(['ticket' => [__('raffle.tickets.errors.too_many', ['max' => 500])]]);

        return;
    }

    $this->fail('No exception thrown.');
});

test('normalize keeps digits only and drops leading zeros', function () {
    expect(TicketInput::normalize('0042'))->toBe(42)
        ->and(TicketInput::normalize(' 7 '))->toBe(7)
        ->and(TicketInput::normalize('000'))->toBe(0)
        ->and(TicketInput::normalize('A12'))->toBeNull()
        ->and(TicketInput::normalize(''))->toBeNull();
});
