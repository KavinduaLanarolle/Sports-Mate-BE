<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SignInCode extends Mailable
{
    public function __construct(public readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} is your Sports Mate code");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.signin-code', text: 'emails.signin-code-text');
    }
}
