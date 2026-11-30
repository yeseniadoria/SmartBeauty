<?php

namespace App\Mail;

use App\Models\CicloRetoque;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RecordatorioRetoqueMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CicloRetoque $ciclo)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Es hora de agendar tu retoque en Lina Diosa Nails',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.retoques.recordatorio',
            with: [
                'urlReserva' => route('reservar.index'),
            ],
        );
    }
}
