<?php

namespace App\Mail;

use App\Models\Reserve;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservationExpiredMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reserve $reserve) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Reserva caducada - BibloBook');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.library-event',
            with: [
                'title' => 'Tu reserva ha caducado',
                'greeting' => 'Hola '.$this->reserve->user->name,
                'bodyText' => 'El plazo de 48 horas para recoger el ejemplar ha terminado y la reserva ya no está activa.',
                'bookTitle' => $this->reserve->copy->book->title,
                'libraryName' => $this->reserve->copy->library->name,
                'dateLabel' => 'La reserva caducó el',
                'dateValue' => $this->reserve->expiration_date->format('d/m/Y H:i'),
            ],
        );
    }
}
