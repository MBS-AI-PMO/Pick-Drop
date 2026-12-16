<?php

namespace App\Http\Controllers;

use App\Models\DataDeletionRequest;
use App\Models\NotificationPreference;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Http\Request;

class LegalController extends Controller
{
    public function show(string $page)
    {
        abort_unless(in_array($page, ['privacy', 'terms', 'refund', 'cookies'], true), 404);

        return view('legal.'.$page, [
            'settings' => PlatformSetting::current(),
            'updated' => 'December 2026',
        ]);
    }

    /**
     * Signed one-click unsubscribe from non-essential email. Account and security emails are unaffected.
     */
    public function unsubscribe(Request $request)
    {
        $email = (string) $request->query('email');
        $user = User::query()->where('email', $email)->first();
        if ($user) {
            NotificationPreference::updateOrCreate(
                ['user_id' => $user->id],
                ['email_enabled' => false, 'weekly_updates' => false, 'promotions' => false]
            );
        }

        return view('legal.unsubscribed', ['email' => $email]);
    }

    public function deletionForm()
    {
        return view('legal.data-deletion', ['settings' => PlatformSetting::current()]);
    }

    public function deletionStore(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'details' => ['nullable', 'string', 'max:2000'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Please confirm that you want your data deleted.']);

        DataDeletionRequest::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'details' => $validated['details'] ?? null,
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('legal.data-deletion')->with('success', 'Your request has been received. We will contact you at the email address you gave to confirm your identity before deleting anything.');
    }
}
