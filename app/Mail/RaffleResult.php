<?php

namespace App\Mail;

use App\Models\RafflePrize;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Result of the raffle draw for a volunteer who declared tickets: the prizes
 * won, or a thank-you note.
 */
class RaffleResult extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, array{prize: RafflePrize, ticket: int}>  $wins
     */
    public function __construct(public User $user, public Collection $wins) {}

    public function envelope(): Envelope
    {
        $subject = $this->wins->isNotEmpty() ? 'raffle.mail.subject_winner' : 'raffle.mail.subject_thanks';

        return new Envelope(subject: __($subject, ['name' => config('marche.name')]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.raffle-result');
    }
}
