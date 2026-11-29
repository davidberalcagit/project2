<?php

namespace App\Mail;

use App\Models\Borrow;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BorrowCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Borrow $borrow) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Préstamo registrado - BibloBook');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.library-event',
            with: [
                'title' => 'Préstamo registrado',
                'greeting' => 'Hola '.$this->borrow->user->name,
                'bodyText' => 'El préstamo del siguiente libro se ha registrado correctamente.',
                'bookTitle' => $this->borrow->copy->book->title,
                'libraryName' => $this->borrow->copy->library->name,
                'dateLabel' => 'Fecha límite de devolución',
                'dateValue' => $this->borrow->deadline->format('d/m/Y'),
            ],
        );
    }
}
