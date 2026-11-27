<?php

namespace App\Mail;

use App\Models\Disertante;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitacionDisertante extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Disertante $disertante, public string $token)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Te invitaron a '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.invitacion-disertante',
            with: [
                'nombre' => $this->disertante->nombre,
                'url' => route('password.reset', ['token' => $this->token, 'email' => $this->disertante->user->email]),
                'minutos' => config('auth.passwords.users.expire'),
            ],
        );
    }
}
