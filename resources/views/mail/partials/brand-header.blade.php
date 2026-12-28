@php
    $__platform = \App\Models\PlatformSetting::current();
    $__logo = null;
    if (filled($__platform->logo_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($__platform->logo_path)) {
        try {
            $__logo = isset($message) ? $message->embed(\Illuminate\Support\Facades\Storage::disk('public')->path($__platform->logo_path)) : null;
        } catch (\Throwable $e) {
            $__logo = null;
        }
    }
@endphp
@if($__logo)
    <img src="{{ $__logo }}" alt="{{ $__platform->portalName() }}" style="display:block;max-height:48px;max-width:180px;border:0;">
@else
    <span style="font-size:22px;font-weight:bold;color:#1f4e79;letter-spacing:1px;">{{ $__platform->portalName() }}</span>
@endif
