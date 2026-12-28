@extends('legal.layout')
@section('title', 'Delete my data')

@section('content')
<h1>Delete my data</h1>
<p class="meta">You can ask us to delete your account and personal data.</p>

@if(session('success'))
  <div class="alert alert--ok" role="status">{{ session('success') }}</div>
@endif
@if($errors->any())
  <div class="alert alert--err" role="alert">Please fix the highlighted fields and try again.</div>
@endif

<p>If you use the app, the quickest way is <strong>Account &rarr; Delete account</strong>. If you cannot sign in, use this form. We will email you to confirm it is really you before anything is deleted. We may need to keep invoices and payment records that the law requires us to keep.</p>

<form method="POST" action="{{ route('legal.data-deletion.store') }}" novalidate>
  @csrf
  <label for="name">Full name</label>
  <input type="text" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">
  @error('name')<div class="field-error">{{ $message }}</div>@enderror

  <label for="email">Email address on your account</label>
  <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
  @error('email')<div class="field-error">{{ $message }}</div>@enderror

  <label for="phone">Phone number (optional)</label>
  <input type="text" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel">
  @error('phone')<div class="field-error">{{ $message }}</div>@enderror

  <label for="details">Anything we should know (optional)</label>
  <textarea id="details" name="details" rows="4">{{ old('details') }}</textarea>

  <label class="check" for="confirm">
    <input type="checkbox" id="confirm" name="confirm" value="1" {{ old('confirm') ? 'checked' : '' }} required>
    <span>I understand that my account and personal data will be permanently deleted.</span>
  </label>
  @error('confirm')<div class="field-error">{{ $message }}</div>@enderror

  <button type="submit" class="btn">Send deletion request</button>
</form>
@endsection
