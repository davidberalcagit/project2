<?php

namespace App\Mail;

use App\Models\Reserve;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservationCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reserve $reserve) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirmación de reserva - BibloBook');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.library-event',
            with: [
                'title' => 'Reserva confirmada',
                'greeting' => 'Hola '.$this->reserve->user->name,
                'bodyText' => 'Hemos reservado este ejemplar para ti. Tienes 48 horas desde el inicio de la reserva para recogerlo.',
                'bookTitle' => $this->reserve->copy->book->title,
                'libraryName' => $this->reserve->copy->library->name,
                'dateLabel' => 'La reserva caduca el',
                'dateValue' => $this->reserve->expiration_date->format('d/m/Y H:i'),
            ],
        );
    }
}
