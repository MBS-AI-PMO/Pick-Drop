<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/**
 * Admin-editable emails. A row only exists once a template has been edited;
 * until then (or after "Reset to default") the built-in text in defaults() is used.
 * Placeholders are written as {name} and filled in by the mailable.
 */
class EmailTemplate extends Model
{
    protected $fillable = ['key', 'subject', 'body'];

    /**
     * @return array<string, array{name: string, description: string, subject: string, body: string, placeholders: array<string, string>, sample: array<string, string>}>
     */
    public static function defaults(): array
    {
        return [
            'email-verification-code' => [
                'name' => 'Email verification code',
                'description' => 'Sent when a user needs to verify their email address.',
                'subject' => 'Verify Your Email Address',
                'body' => '<p>Hi {name},</p>'
                    ."\n".'<p>Your email verification code is: <strong style="font-size: 18px; letter-spacing: 2px;">{code}</strong></p>'
                    ."\n".'<p>This code expires in 30 minutes. If you did not request this, you can ignore this email.</p>',
                'placeholders' => ['name' => 'User name', 'code' => 'Verification code', 'portal_name' => 'Portal name'],
                'sample' => ['name' => 'Ali Khan', 'code' => '482913'],
            ],
            'phone-verification-code' => [
                'name' => 'Phone verification code',
                'description' => 'Sent by email with the code for verifying a phone number.',
                'subject' => 'Verify Your Phone Number',
                'body' => '<p>Hi {name},</p>'
                    ."\n".'<p>Your phone verification code for {phone} is: <strong style="font-size: 18px; letter-spacing: 2px;">{code}</strong></p>'
                    ."\n".'<p>This code expires in 10 minutes. If you did not request this, you can ignore this email.</p>',
                'placeholders' => ['name' => 'User name', 'code' => 'Verification code', 'phone' => 'Phone number', 'portal_name' => 'Portal name'],
                'sample' => ['name' => 'Ali Khan', 'code' => '482913', 'phone' => '+92 300 1234567'],
            ],
            'account-verified' => [
                'name' => 'Account verified',
                'description' => 'Sent when an admin approves a user\'s identity verification.',
                'subject' => 'Your {portal_name} account is verified',
                'body' => '<p>Hi {name},</p>'
                    ."\n".'<p>Your identity verification has been approved. Your {portal_name} account is now verified.</p>'
                    ."\n".'<p>{next_steps}</p>'
                    ."\n".'<p>If you did not create this account, please contact support.</p>',
                'placeholders' => ['name' => 'User name', 'next_steps' => 'Next-step text (differs for self-commute and parent accounts)', 'portal_name' => 'Portal name'],
                'sample' => ['name' => 'Ali Khan', 'next_steps' => 'Next, add your children details in the app so we can arrange their pick and drop.'],
            ],
            'account-verification-rejected' => [
                'name' => 'Verification rejected',
                'description' => 'Sent when an admin rejects a user\'s identity verification.',
                'subject' => '{portal_name} identity verification update',
                'body' => '<p>Hi {name},</p>'
                    ."\n".'<p>Your identity verification could not be approved.</p>'
                    ."\n".'<p><strong>Reason:</strong> {reason}</p>'
                    ."\n".'<p>Please update your documents and submit verification again from the app.</p>',
                'placeholders' => ['name' => 'User name', 'reason' => 'Rejection reason entered by the admin', 'portal_name' => 'Portal name'],
                'sample' => ['name' => 'Ali Khan', 'reason' => 'The CNIC photo was not readable.'],
            ],
        ];
    }

    /**
     * Fixed footer on every template email: who we are, and how to opt out. Not editable, so it cannot be removed by mistake.
     */
    protected static function footer(PlatformSetting $portal, ?string $recipient): string
    {
        $name = filled($portal->business_name) ? $portal->business_name : $portal->portalName();
        $lines = [e($name).(filled($portal->registration_number) ? ' · Reg. no. '.e($portal->registration_number) : '')];
        if (filled($portal->address)) {
            $lines[] = e($portal->address);
        }
        $contact = array_filter([$portal->support_email, $portal->support_phone]);
        if ($contact) {
            $lines[] = e(implode(' · ', $contact));
        }
        if ($recipient) {
            $url = URL::signedRoute('email.unsubscribe', ['email' => $recipient]);
            $lines[] = 'Do not want non-essential emails? <a href="'.e($url).'" style="color:#1d4ed8;">Unsubscribe</a>. '
                .'Account and security emails (like verification codes) are still sent because you need them.';
        }

        return '<hr style="border:0;border-top:1px solid #dfe2e8;margin:24px 0 12px;">'
            .'<p style="font-size:12px;line-height:1.6;color:#596070;margin:0;">'.implode('<br>', $lines).'</p>';
    }

    public static function definition(string $key): ?array
    {
        return static::defaults()[$key] ?? null;
    }

    /**
     * Saved template if one exists, otherwise the built-in default.
     *
     * @return array{subject: string, body: string}
     */
    public static function resolve(string $key): array
    {
        $default = static::definition($key);
        try {
            $row = static::query()->where('key', $key)->first();
        } catch (\Throwable $e) {
            $row = null;
        }

        return [
            'subject' => $row?->subject ?? $default['subject'],
            'body' => $row?->body ?? $default['body'],
        ];
    }

    /**
     * Fill the placeholders. Values are HTML-escaped in the body, plain in the subject.
     *
     * @param  array<string, string>  $vars
     * @return array{subject: string, html: string}
     */
    public static function render(string $key, array $vars, ?string $recipient = null): array
    {
        $portal = PlatformSetting::current();
        $vars += ['portal_name' => $portal->portalName()];
        $template = static::resolve($key);

        $subjectVars = [];
        $bodyVars = [];
        foreach ($vars as $name => $value) {
            $subjectVars['{'.$name.'}'] = (string) $value;
            $bodyVars['{'.$name.'}'] = e((string) $value);
        }

        $html = strtr($template['body'], $bodyVars).static::footer($portal, $recipient);
        if (stripos($html, '<html') === false) {
            $html = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>';
        }

        return ['subject' => strtr($template['subject'], $subjectVars), 'html' => $html];
    }
}
