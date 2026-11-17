<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class VerifyEmail extends Mailable
{
    use Queueable, SerializesModels;


    public $verificationUrl;

    // Minutos de vigencia del enlace firmado (el correo lo dice; antes vencía sin aviso)
    public const EXPIRES_MINUTES = 60;
    public int $expiresMinutes = self::EXPIRES_MINUTES;

    /**
     * Create a new message instance.
     */
    public function __construct($user)
    {
        $this->verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(self::EXPIRES_MINUTES), ['id' => $user->id, 'hash' => sha1($user->email)]);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verifica tu cuenta en Summit Horns',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.verify-email',
            text: 'emails.text.verify-email', // texto plano: clientes sin HTML y mejor puntaje antispam
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
