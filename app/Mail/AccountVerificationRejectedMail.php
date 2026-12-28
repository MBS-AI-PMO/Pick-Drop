<?php

namespace App\Mail;

use App\Models\User;
use App\Mail\Concerns\SendsAsPickDrop;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountVerificationRejectedMail extends Mailable
{
    use Queueable, SerializesModels, SendsAsPickDrop;

    public function __construct(public User $user, public string $reason)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->pickDropFrom(),
            subject: $this->templateSubject('account-verification-rejected', $this->vars())
        );
    }

    public function content(): Content
    {
        return $this->templateContent('account-verification-rejected', $this->vars());
    }

    private function vars(): array
    {
        return ['name' => (string) $this->user->name, 'reason' => $this->reason];
    }
}
