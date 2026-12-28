@extends('layout.master')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap grid-margin">
  <div>
    <h4 class="mb-1">{{ $definition['name'] }}</h4>
    <p class="text-secondary mb-0">{{ $definition['description'] }}</p>
  </div>
  <a href="{{ route('email-templates.index') }}" class="btn btn-sm btn-outline-secondary">Back to templates</a>
</div>

@include('pickdrop.settings.partials-tabs')

<div class="row g-3">
  <div class="col-lg-7">
    <form method="POST" action="{{ route('email-templates.update', $key) }}">
      @csrf
      @method('PUT')
      <div class="card mb-3">
        <div class="card-body">
          <label class="form-label">Subject</label>
          <input class="form-control mb-3" name="subject" value="{{ old('subject', $template['subject']) }}" required maxlength="255">
          <label class="form-label">Body (HTML)</label>
          <textarea class="form-control font-monospace" name="body" rows="14" required>{{ old('body', $template['body']) }}</textarea>
          <div class="form-text mt-2">
            Put a placeholder in curly braces where the real value should go:
            @foreach($definition['placeholders'] as $placeholder => $label)
              <code title="{{ $label }}">{{ '{'.$placeholder.'}' }}</code>@if(! $loop->last), @endif
            @endforeach
          </div>
        </div>
      </div>
      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Save template</button>
      </div>
    </form>
    @if($isCustomised)
      <form method="POST" action="{{ route('email-templates.reset', $key) }}" class="mt-2" onsubmit="return confirm('Discard your changes and go back to the default text?');">
        @csrf
        <button type="submit" class="btn btn-link text-danger p-0">Reset to default</button>
      </form>
    @endif
  </div>

  <div class="col-lg-5 d-flex flex-column gap-3">
    <div class="card">
      <div class="card-header"><h6 class="mb-0">Preview (saved version, sample data)</h6></div>
      <div class="card-body">
        <p class="small text-secondary mb-2"><strong>Subject:</strong> {{ $preview['subject'] }}</p>
        <iframe srcdoc="{{ $preview['html'] }}" sandbox style="width:100%; height:280px; border:1px solid var(--bs-border-color); border-radius:6px; background:#fff;"></iframe>
      </div>
    </div>
    <div class="card flex-grow-1">
      <div class="card-header"><h6 class="mb-0">Send a test</h6></div>
      <div class="card-body">
        <p class="text-secondary small">Sends the saved template with sample data.</p>
        <form method="POST" action="{{ route('email-templates.test', $key) }}">
          @csrf
          <input type="email" class="form-control mb-3 @error('test_email') is-invalid @enderror" name="test_email" value="{{ old('test_email', auth()->user()->email ?? '') }}" required>
          @error('test_email')<div class="invalid-feedback d-block mb-3">{{ $message }}</div>@enderror
          <button type="submit" class="btn btn-outline-primary">Send test email</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
