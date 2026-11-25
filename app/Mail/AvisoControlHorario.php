<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso automático al responsable cuando quedan jornadas sin cerrar (16:30)
 * o cuando pasan a revisión por olvido al final del día (22:00).
 */
class AvisoControlHorario extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  string  $asunto  Asunto del correo.
     * @param  string  $titulo  Título principal de la cabecera naranja.
     * @param  string  $introduccion  Texto explicativo de la situación.
     * @param  array<int, array{empleado: string, fecha: string, hora_entrada: string, detalle: string, estado: string}>  $registros
     * @param  string  $urlPanel  Enlace directo al panel de administración.
     */
    public function __construct(
        public readonly string $asunto,
        public readonly string $titulo,
        public readonly string $introduccion,
        public readonly array $registros,
        public readonly string $urlPanel,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->asunto);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.aviso-control-horario');
    }
}
