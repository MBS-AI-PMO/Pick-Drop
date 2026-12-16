@extends('layout.master')

@section('content')
@php
  $statuses = [
    'open'        => ['Open', '#e5484d'],
    'in_progress' => ['In progress', '#d97706'],
    'resolved'    => ['Resolved', '#16a34a'],
    'closed'      => ['Closed', '#6b7280'],
  ];
  [$statusLabel, $statusColor] = $statuses[$issue->status] ?? [ucfirst(str_replace('_', ' ', (string) $issue->status)), '#6b7280'];
  $reporter = $issue->user?->name ?? 'Unknown user';
  $initials = collect(explode(' ', trim($reporter)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 grid-margin">
  <div>
    <a href="{{ route('issues.index') }}" class="cp-back"><i data-lucide="arrow-left" style="width:14px;height:14px;"></i> All complaints</a>
    <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
      <h4 class="mb-0">{{ $issue->subject ?: 'Complaint' }}</h4>
      <span class="cp-status" style="--c: {{ $statusColor }}">{{ $statusLabel }}</span>
    </div>
    <p class="text-secondary small mb-0 mt-1">
      Complaint #{{ $issue->id }} · Reported {{ $issue->created_at?->diffForHumans() }}
    </p>
  </div>
  <form action="{{ route('issues.destroy', $issue) }}" method="POST" onsubmit="confirmDelete(event, this)">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
      <i data-lucide="trash-2" style="width:14px;height:14px;"></i> Delete
    </button>
  </form>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card cp-card mb-3">
      <div class="card-body">
        <div class="cp-reporter">
          <span class="cp-avatar">{{ $initials ?: '?' }}</span>
          <div class="min-w-0">
            <div class="fw-semibold">{{ $reporter }}</div>
            <div class="text-secondary small">{{ $issue->user?->email ?: 'No email on file' }}</div>
          </div>
        </div>

        <div class="cp-meta">
          <div>
            <span class="cp-meta-label">Type</span>
            <span class="cp-meta-value">{{ ucfirst($issue->type ?: 'general') }}</span>
          </div>
          <div>
            <span class="cp-meta-label">Pickup request</span>
            <span class="cp-meta-value">
              @if($issue->pickup_request_id)
                <a href="{{ route('pickup-requests.show', $issue->pickup_request_id) }}" class="cp-link">#{{ $issue->pickup_request_id }} <i data-lucide="arrow-up-right" style="width:13px;height:13px;"></i></a>
              @else
                —
              @endif
            </span>
          </div>
          @if($issue->eta_minutes)
            <div>
              <span class="cp-meta-label">ETA change</span>
              <span class="cp-meta-value">{{ $issue->eta_minutes }} min</span>
            </div>
          @endif
        </div>

        <div class="cp-section-title">What happened</div>
        <blockquote class="cp-quote">{{ $issue->description ?: 'No description was provided.' }}</blockquote>
      </div>
    </div>

    <div class="card cp-card">
      <div class="card-body">
        <div class="cp-section-title mb-3">Timeline</div>
        <ul class="cp-timeline list-unstyled mb-0">
          <li>
            <span class="cp-dot"></span>
            <div class="fw-medium">Complaint submitted</div>
            <div class="text-secondary small">{{ $issue->created_at?->format('d M Y, h:i A') }}</div>
          </li>
          @if($issue->resolved_at)
            <li>
              <span class="cp-dot is-done"></span>
              <div class="fw-medium">Marked {{ strtolower($statusLabel) }}{{ $issue->resolver?->name ? ' by '.$issue->resolver->name : '' }}</div>
              <div class="text-secondary small">{{ $issue->resolved_at->format('d M Y, h:i A') }}</div>
            </li>
          @endif
        </ul>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card cp-card">
      <div class="card-body">
        <div class="cp-section-title mb-3">Handle this complaint</div>
        <form method="POST" action="{{ route('issues.status', $issue) }}">
          @csrf
          <div class="cp-seg mb-3" role="radiogroup" aria-label="Status">
            @foreach($statuses as $value => [$label, $color])
              <label style="--c: {{ $color }}">
                <input type="radio" name="status" value="{{ $value }}" {{ $issue->status === $value ? 'checked' : '' }} required>
                <span>{{ $label }}</span>
              </label>
            @endforeach
          </div>
          <label class="form-label small text-secondary mb-1" for="adminNotes">Note for the team</label>
          <textarea id="adminNotes" name="admin_notes" class="form-control mb-3" rows="4" placeholder="What was done, or what happens next?">{{ old('admin_notes', $issue->admin_notes) }}</textarea>
          <button class="btn btn-primary w-100" type="submit">Save changes</button>
        </form>
      </div>
    </div>
  </div>
</div>

<style>
  .cp-back { display: inline-flex; align-items: center; gap: 4px; font-size: 12.5px; color: #6b7280; text-decoration: none; }
  .cp-back:hover { color: #1f4e79; }
  .cp-status { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; color: var(--c); background: color-mix(in srgb, var(--c) 12%, transparent); }
  .cp-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: var(--c); }
  .cp-card { border-radius: 12px; }
  .cp-reporter { display: flex; align-items: center; gap: 12px; padding-bottom: 16px; border-bottom: 1px solid #eef0f3; }
  .cp-avatar { flex: 0 0 40px; width: 40px; height: 40px; border-radius: 50%; background: #1f4e79; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 600; }
  .cp-meta { display: flex; flex-wrap: wrap; gap: 28px; padding: 16px 0; }
  .cp-meta-label { display: block; font-size: 11.5px; color: #8b94a3; margin-bottom: 2px; }
  .cp-meta-value { font-size: 14px; font-weight: 600; }
  .cp-link { display: inline-flex; align-items: center; gap: 2px; color: #1f4e79; text-decoration: none; }
  .cp-link:hover { text-decoration: underline; }
  .cp-section-title { font-size: 12px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #8b94a3; }
  .cp-quote { margin: 8px 0 0; padding: 12px 16px; border-left: 3px solid #1f4e79; background: #f7f9fb; border-radius: 0 8px 8px 0; font-size: 14.5px; line-height: 1.6; white-space: pre-line; }
  .cp-timeline { position: relative; padding-left: 22px; }
  .cp-timeline::before { content: ''; position: absolute; left: 5px; top: 6px; bottom: 6px; width: 2px; background: #e5e7eb; }
  .cp-timeline li { position: relative; padding-bottom: 14px; }
  .cp-timeline li:last-child { padding-bottom: 0; }
  .cp-dot { position: absolute; left: -22px; top: 4px; width: 12px; height: 12px; border-radius: 50%; background: #fff; border: 2px solid #1f4e79; }
  .cp-dot.is-done { border-color: #16a34a; background: #16a34a; }
  .cp-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
  .cp-seg label { margin: 0; cursor: pointer; }
  .cp-seg input { position: absolute; opacity: 0; pointer-events: none; }
  .cp-seg span { display: block; padding: 8px 10px; text-align: center; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 13px; font-weight: 500; color: #4b5563; transition: all .15s ease; }
  .cp-seg label:hover span { border-color: var(--c); }
  .cp-seg input:checked + span { border-color: var(--c); color: var(--c); background: color-mix(in srgb, var(--c) 10%, transparent); font-weight: 600; }
  .cp-seg input:focus-visible + span { box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 25%, transparent); }
  html[data-bs-theme="dark"] .cp-reporter { border-color: rgba(255,255,255,.08); }
  html[data-bs-theme="dark"] .cp-quote { background: rgba(255,255,255,.05); }
  html[data-bs-theme="dark"] .cp-seg span { border-color: rgba(255,255,255,.12); color: #cbd5e1; }
</style>

@endsection
