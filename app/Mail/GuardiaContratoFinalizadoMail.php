<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GuardiaContratoFinalizadoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nombreGuardia,
        public string $correoGuardia,
        public string $motivo,
        public string $rutaArchivo,
        public string $nombreOriginal,
        public ?string $mimeArchivo = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Finalización de contrato y baja de acceso - SIRECOE COE',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.guardia_contrato_finalizado',
        );
    }

    public function attachments(): array
    {
        $att = Attachment::fromPath($this->rutaArchivo)->as($this->nombreOriginal);
        if ($this->mimeArchivo) {
            $att->withMime($this->mimeArchivo);
        }

        return [$att];
    }
}
