<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessage extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array{nombre: string, correo: string, mensaje: string} $contact */
    public function __construct(public array $contact) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new \Illuminate\Mail\Mailables\Address($this->contact['correo'], $this->contact['nombre'])],
            subject: 'Mensaje de contacto de GanTek',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact');
    }
}
