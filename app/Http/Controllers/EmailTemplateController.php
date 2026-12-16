<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EmailTemplateController extends Controller
{
    public function index()
    {
        $templates = EmailTemplate::defaults();
        $customised = EmailTemplate::query()->pluck('key')->all();

        return view('pickdrop.settings.email-templates.index', compact('templates', 'customised'));
    }

    public function edit(string $key)
    {
        $definition = $this->definitionOrFail($key);
        $template = EmailTemplate::resolve($key);
        $isCustomised = EmailTemplate::query()->where('key', $key)->exists();
        $preview = EmailTemplate::render($key, $definition['sample']);

        return view('pickdrop.settings.email-templates.edit', compact('key', 'definition', 'template', 'isCustomised', 'preview'));
    }

    public function update(Request $request, string $key)
    {
        $this->definitionOrFail($key);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:65000'],
        ]);

        EmailTemplate::updateOrCreate(['key' => $key], $validated);

        return back()->with('success', 'Email template saved.');
    }

    public function reset(string $key)
    {
        $this->definitionOrFail($key);
        EmailTemplate::query()->where('key', $key)->delete();

        return redirect()->route('email-templates.edit', $key)->with('success', 'Template reset to the default.');
    }

    public function test(Request $request, string $key)
    {
        $definition = $this->definitionOrFail($key);
        $request->validate(['test_email' => ['required', 'email']]);

        PlatformSetting::current()->applyMailConfig();
        $rendered = EmailTemplate::render($key, $definition['sample']);

        try {
            Mail::html($rendered['html'], function ($message) use ($request, $rendered) {
                $message->to($request->input('test_email'))->subject('[Test] '.$rendered['subject']);
            });
        } catch (\Throwable $e) {
            return back()->withErrors(['test_email' => 'Could not send: '.$e->getMessage()]);
        }

        return back()->with('success', 'Test email sent to '.$request->input('test_email').' using sample data.');
    }

    private function definitionOrFail(string $key): array
    {
        return EmailTemplate::definition($key) ?? abort(404);
    }
}
