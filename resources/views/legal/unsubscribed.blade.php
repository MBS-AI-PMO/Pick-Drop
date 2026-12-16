@extends('legal.layout')
@section('title', 'Unsubscribed')

@section('content')
<h1>You are unsubscribed</h1>
<p class="meta">{{ $email }}</p>
<p>We will no longer send you non-essential emails such as updates and promotions. You will still receive emails that are needed for your account, like verification codes and security notices.</p>
<p>You can change this at any time in the app under notification settings.</p>
@endsection
