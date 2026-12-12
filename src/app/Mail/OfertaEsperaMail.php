<?php

namespace App\Mail;

use App\Models\Configuracion;
use App\Models\OfertaEspera;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OfertaEsperaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public OfertaEspera $oferta,
        public string $urlAceptar,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Se liberó un cupo en '.Configuracion::nombreNegocio(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ofertas.espera',
        );
    }
}
