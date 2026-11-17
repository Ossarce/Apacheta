<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public $token;
    public $email;
    public int $expiresMinutes; // vigencia del token (config/auth.php), dicha en el correo

    /**
     * Create a new message instance.
     */
    public function __construct($token, $email)
    {
        // Log para confirmar que el token se está recibiendo
        // Log::info('Token en PasswordResetMail: ' . $token);

        $this->token = $token;
        $this->email = $email;
        $this->expiresMinutes = (int) config('auth.passwords.users.expire', 60);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Restablece tu contraseña de Summit Horns',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.reset-password',
            text: 'emails.text.reset-password',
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
