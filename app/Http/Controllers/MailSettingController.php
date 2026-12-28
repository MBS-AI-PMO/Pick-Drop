<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MailSettingController extends Controller
{
    public function edit()
    {
        $settings = PlatformSetting::current();

        return view('pickdrop.settings.mail', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'mail_enabled' => ['nullable', 'boolean'],
            'mail_host' => ['required_if:mail_enabled,1', 'nullable', 'string', 'max:255'],
            'mail_port' => ['required_if:mail_enabled,1', 'nullable', 'integer', 'min:1', 'max:65535'],
            'mail_encryption' => ['nullable', 'in:tls,ssl'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['required_if:mail_enabled,1', 'nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:100'],
        ]);

        // Blank password keeps the saved one, same as the other secrets in Platform settings.
        if (! filled($validated['mail_password'] ?? null)) {
            unset($validated['mail_password']);
        }
        $validated['mail_enabled'] = $request->boolean('mail_enabled');

        PlatformSetting::current()->update($validated);

        return back()->with('success', 'Email settings saved.');
    }

    public function test(Request $request)
    {
        $request->validate(['test_email' => ['required', 'email']]);

        $settings = PlatformSetting::current();
        $settings->applyMailConfig();

        try {
            Mail::raw('This is a test email from '.$settings->portalName().'. Your email settings are working.', function ($message) use ($request, $settings) {
                $message->to($request->input('test_email'))->subject($settings->portalName().' test email');
            });
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['test_email' => 'Could not send: '.$e->getMessage()]);
        }

        return back()->with('success', 'Test email sent to '.$request->input('test_email').'.');
    }
}
