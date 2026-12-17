<?php

declare(strict_types=1);

namespace App\Mail;

use App\Services\AuthService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Código de 6 dígitos do login por e-mail. Sai na hora (sem fila): o scheduler só processa a fila
 * de minuto em minuto, e a pessoa está esperando na tela.
 */
final class CodigoDeLogin extends Mailable
{
    public function __construct(
        public readonly string $codigo,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Seu código de acesso: {$this->codigo}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.codigo-de-login',
            with: ['validade' => AuthService::VALIDADE_CODIGO_MINUTOS],
        );
    }
}
