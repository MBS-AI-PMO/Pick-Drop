<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PlatformSetting extends Model
{
    protected $fillable = [
        'sms_enabled',
        'sms_provider',
        'sms_api_url',
        'sms_api_key',
        'sms_sender',
        'fcm_enabled',
        'fcm_server_key',
        'jazzcash_enabled',
        'jazzcash_merchant_id',
        'jazzcash_password',
        'jazzcash_integrity_salt',
        'jazzcash_return_url',
        'jazzcash_sandbox',
        'easypaisa_enabled',
        'easypaisa_store_id',
        'easypaisa_hash_key',
        'easypaisa_return_url',
        'easypaisa_sandbox',
        'cancel_hours',
        'cancel_fee_percent',
        'geofence_meters',
        'referral_bonus',
        'pickup_otp_enabled',
        'portal_name',
        'portal_tagline',
        'logo_path',
        'favicon_path',
        'support_email',
        'support_phone',
        'address',
        'footer_text',
        'business_name',
        'registration_number',
        'mail_enabled',
        'mail_host',
        'mail_port',
        'mail_encryption',
        'mail_username',
        'mail_password',
        'mail_from_address',
        'mail_from_name',
    ];

    protected function casts(): array
    {
        return [
            'sms_enabled' => 'boolean',
            'fcm_enabled' => 'boolean',
            'jazzcash_enabled' => 'boolean',
            'jazzcash_sandbox' => 'boolean',
            'easypaisa_enabled' => 'boolean',
            'easypaisa_sandbox' => 'boolean',
            'pickup_otp_enabled' => 'boolean',
            'mail_enabled' => 'boolean',
            'mail_password' => 'encrypted',
            'sms_api_key' => 'encrypted',
            'fcm_server_key' => 'encrypted',
            'jazzcash_password' => 'encrypted',
            'jazzcash_integrity_salt' => 'encrypted',
            'easypaisa_hash_key' => 'encrypted',
            'cancel_fee_percent' => 'float',
            'referral_bonus' => 'float',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'cancel_hours' => 24,
                'cancel_fee_percent' => 0,
                'geofence_meters' => 300,
                'referral_bonus' => 0,
                'pickup_otp_enabled' => true,
            ]
        );
    }

    public function portalName(): string
    {
        return filled($this->portal_name) ? $this->portal_name : 'PickDrop';
    }

    public function logoUrl(): ?string
    {
        return filled($this->logo_path) ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function faviconUrl(): string
    {
        return filled($this->favicon_path) ? Storage::disk('public')->url($this->favicon_path) : asset('/favicon.ico');
    }

    /**
     * Point Laravel's default SMTP mailer at the settings saved in the panel.
     * Does nothing unless custom mail is enabled and a host is set, so .env stays the fallback.
     */
    public function applyMailConfig(): void
    {
        if (! $this->mail_enabled || ! filled($this->mail_host)) {
            return;
        }

        $port = (int) ($this->mail_port ?: 587);
        $ssl = $this->mail_encryption === 'ssl' || $port === 465;

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $this->mail_host,
            'mail.mailers.smtp.port' => $port,
            'mail.mailers.smtp.scheme' => $ssl ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => $this->mail_username,
            'mail.mailers.smtp.password' => $this->mail_password,
        ]);

        if (filled($this->mail_from_address)) {
            config(['mail.from.address' => $this->mail_from_address]);
        }
        if (filled($this->mail_from_name)) {
            config(['mail.from.name' => $this->mail_from_name]);
        }
    }

    public function jazzcashReady(): bool
    {
        return (bool) $this->jazzcash_enabled
            && filled($this->jazzcash_merchant_id)
            && filled($this->jazzcash_password)
            && filled($this->jazzcash_integrity_salt);
    }

    public function easypaisaReady(): bool
    {
        return (bool) $this->easypaisa_enabled
            && filled($this->easypaisa_store_id)
            && filled($this->easypaisa_hash_key);
    }
}
