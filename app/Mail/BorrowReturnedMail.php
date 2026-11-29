<?php

namespace App\Mail;

use App\Models\Borrow;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BorrowReturnedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Borrow $borrow) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Devolución registrada - BibloBook');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.library-event',
            with: [
                'title' => 'Devolución completada',
                'greeting' => 'Hola '.$this->borrow->user->name,
                'bodyText' => 'Hemos registrado la devolución del libro. Gracias por utilizar BibloBook.',
                'bookTitle' => $this->borrow->copy->book->title,
                'libraryName' => $this->borrow->copy->library->name,
                'dateLabel' => 'Fecha de devolución',
                'dateValue' => $this->borrow->returned_at->format('d/m/Y H:i'),
            ],
        );
    }
}
