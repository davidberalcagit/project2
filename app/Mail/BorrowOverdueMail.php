<?php

namespace App\Mail;

use App\Models\Borrow;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BorrowOverdueMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Borrow $borrow) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Préstamo vencido - BibloBook');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.library-event',
            with: [
                'title' => 'Tienes un préstamo vencido',
                'greeting' => 'Hola '.$this->borrow->user->name,
                'bodyText' => 'El plazo de devolución de este libro ha terminado. Por favor, devuélvelo en la biblioteca lo antes posible.',
                'bookTitle' => $this->borrow->copy->book->title,
                'libraryName' => $this->borrow->copy->library->name,
                'dateLabel' => 'La fecha límite era',
                'dateValue' => $this->borrow->deadline->format('d/m/Y'),
            ],
        );
    }
}
