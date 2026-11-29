<?php

namespace App\Mail;

use App\Models\Reserve;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservationAvailableMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reserve $reserve) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'El ejemplar reservado está disponible - BibloBook');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.library-event',
            with: [
                'title' => 'El ejemplar reservado está disponible',
                'greeting' => 'Hola '.$this->reserve->user->name,
                'bodyText' => 'El libro reservado vuelve a estar disponible para ti en la biblioteca.',
                'bookTitle' => $this->reserve->copy->book->title,
                'libraryName' => $this->reserve->copy->library->name,
                'dateLabel' => 'Tu reserva caduca el',
                'dateValue' => $this->reserve->expiration_date->format('d/m/Y H:i'),
            ],
        );
    }
}
