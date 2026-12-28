<?php

namespace App\Mail;

use App\Mail\Concerns\SendsAsPickDrop;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailVerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels, SendsAsPickDrop;

    public string $code;
    public string $userName;

    public function __construct(string $code, string $userName)
    {
        $this->code = $code;
        $this->userName = $userName;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->pickDropFrom(),
            subject: $this->templateSubject('email-verification-code', $this->vars())
        );
    }

    public function content(): Content
    {
        return $this->templateContent('email-verification-code', $this->vars());
    }

    private function vars(): array
    {
        return ['name' => $this->userName, 'code' => $this->code];
    }
}