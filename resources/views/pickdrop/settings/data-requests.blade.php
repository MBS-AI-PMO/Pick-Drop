@extends('layout.master')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap grid-margin">
  <div>
    <h4 class="mb-1">Settings</h4>
    <p class="text-secondary mb-0">Data deletion requests submitted from the public "Delete my data" page</p>
  </div>
  <a href="{{ route('legal.data-deletion') }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">View public page</a>
</div>

@include('pickdrop.settings.partials-tabs')

<div class="card">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr><th>Received</th><th>Person</th><th>Details</th><th>Status</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
        @forelse($requests as $item)
          <tr>
            <td class="text-nowrap">{{ $item->created_at->format('d M Y, H:i') }}</td>
            <td>
              <div class="fw-semibold">{{ $item->name }}</div>
              <div class="small text-secondary">{{ $item->email }}@if($item->phone) · {{ $item->phone }}@endif</div>
            </td>
            <td class="small" style="max-width:280px;">{{ $item->details ?: '—' }}</td>
            <td>
              <span class="badge {{ $item->status === 'completed' ? 'bg-success' : ($item->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($item->status) }}</span>
              @if($item->processed_at)<div class="small text-secondary">{{ $item->processed_at->format('d M Y') }}</div>@endif
            </td>
            <td class="text-end text-nowrap">
              <form method="POST" action="{{ route('data-requests.update', $item) }}" class="d-inline-flex gap-1">
                @csrf
                @method('PUT')
                <select name="status" class="form-select form-select-sm" aria-label="Status for request from {{ $item->name }}">
                  @foreach(['pending', 'completed', 'rejected'] as $status)
                    <option value="{{ $status }}" @selected($item->status === $status)>{{ ucfirst($status) }}</option>
                  @endforeach
                </select>
                <button class="btn btn-sm btn-outline-primary">Save</button>
              </form>
              <form method="POST" action="{{ route('data-requests.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Remove this request record?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger" aria-label="Remove request from {{ $item->name }}">Remove</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-center text-secondary py-5">No deletion requests yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($requests->hasPages())<div class="card-footer">{{ $requests->links() }}</div>@endif
</div>
<p class="text-secondary small mt-3 mb-0">Marking a request completed only records it. Delete the person's account from Users first, then mark it completed.</p>
@endsection
