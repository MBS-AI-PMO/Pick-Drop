<?php

namespace App\Mail;

use App\Models\User;
use App\Mail\Concerns\SendsAsPickDrop;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountVerifiedMail extends Mailable
{
    use Queueable, SerializesModels, SendsAsPickDrop;

    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->pickDropFrom(),
            subject: $this->templateSubject('account-verified', $this->vars())
        );
    }

    public function content(): Content
    {
        return $this->templateContent('account-verified', $this->vars());
    }

    private function vars(): array
    {
        $isSelf = strcasecmp((string) $this->user->role, 'self') === 0;

        return [
            'name' => (string) $this->user->name,
            'next_steps' => $isSelf
                ? 'Next, add your pickup location, drop / office location, and office timing in the app.'
                : 'Next, add your children details in the app so we can arrange their pick and drop.',
        ];
    }
}
