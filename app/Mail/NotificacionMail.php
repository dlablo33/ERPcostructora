<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Correo de una notificación o del resumen diario (varias). */
class NotificacionMail extends Mailable
{
    use Queueable;

    public function __construct(public $notificaciones, public string $asunto, public ?string $desde = null, public ?string $desdeNombre = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->desde ? new Address($this->desde, $this->desdeNombre ?? '') : null,
            subject: $this->asunto,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notificacion', with: [
            'notificaciones' => collect($this->notificaciones),
            'asunto' => $this->asunto,
            'esResumen' => count($this->notificaciones) > 1,
        ]);
    }
}
