<?php

namespace App\Mail;

use App\Models\Cita;
use App\Models\Configuracion;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RecordatorioCitaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Cita $cita,
        public string $urlConfirmacion,
        public string $urlCancelacion,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Recordatorio: tu cita es pronto en '.Configuracion::nombreNegocio(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.citas.recordatorio',
        );
    }
}
