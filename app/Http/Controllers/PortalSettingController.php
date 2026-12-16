<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PortalSettingController extends Controller
{
    public function edit()
    {
        $settings = PlatformSetting::current();

        return view('pickdrop.settings.portal', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'portal_name' => ['required', 'string', 'max:100'],
            'portal_tagline' => ['nullable', 'string', 'max:160'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'registration_number' => ['nullable', 'string', 'max:80'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico,jpg,jpeg,svg', 'max:512'],
        ]);

        $settings = PlatformSetting::current();
        $data = collect($validated)->except(['logo', 'favicon'])->all();

        foreach (['logo' => 'logo_path', 'favicon' => 'favicon_path'] as $input => $column) {
            if ($request->boolean('remove_'.$input) && ! $request->hasFile($input)) {
                $this->deleteFile($settings->{$column});
                $data[$column] = null;
            }
            if ($request->hasFile($input)) {
                $this->deleteFile($settings->{$column});
                $data[$column] = \App\Services\ImageShrinker::store($request->file($input), 'branding', null, 'public', 800);
            }
        }

        $settings->update($data);

        return back()->with('success', 'Portal settings saved.');
    }

    private function deleteFile(?string $path): void
    {
        if (filled($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
