{{-- Initials, with the real photo on top when there is one (a missing file falls back to the initials). --}}
@php
  $photo = $user->avatarUrl() ?: $user->profilePhotoUrl();
  $initials = collect(preg_split('/\s+/', trim((string) $user->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp
<span class="ud-photo" style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * 0.36) }}px;" aria-hidden="true">
  {{ $initials }}
  @if($photo)<img src="{{ $photo }}" alt="" loading="lazy" onerror="this.remove()">@endif
</span>
