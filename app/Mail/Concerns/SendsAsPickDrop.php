<?php

namespace App\Mail\Concerns;

use App\Models\EmailTemplate;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;

trait SendsAsPickDrop
{
    protected function pickDropFrom(): Address
    {
        return new Address((string) config('mail.from.address'), (string) config('mail.from.name', 'PickDrop'));
    }

    /**
     * Subject for an admin-editable template (Settings > Email Templates).
     *
     * @param  array<string, string>  $vars
     */
    protected function templateSubject(string $key, array $vars): string
    {
        return EmailTemplate::render($key, $vars, $this->recipientEmail())['subject'];
    }

    /**
     * @param  array<string, string>  $vars
     */
    protected function templateContent(string $key, array $vars): Content
    {
        return new Content(htmlString: EmailTemplate::render($key, $vars, $this->recipientEmail())['html']);
    }

    private function recipientEmail(): ?string
    {
        return $this->to[0]['address'] ?? null;
    }
}
