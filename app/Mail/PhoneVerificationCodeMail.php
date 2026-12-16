<?php

namespace App\Mail;

use App\Mail\Concerns\SendsAsPickDrop;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PhoneVerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels, SendsAsPickDrop;

    public function __construct(
        public string $code,
        public string $userName,
        public string $phone
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->pickDropFrom(),
            subject: $this->templateSubject('phone-verification-code', $this->vars())
        );
    }

    public function content(): Content
    {
        return $this->templateContent('phone-verification-code', $this->vars());
    }

    private function vars(): array
    {
        return ['name' => $this->userName, 'code' => $this->code, 'phone' => $this->phone];
    }
}
