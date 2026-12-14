@extends('layout.master')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap grid-margin">
  <div>
    <h4 class="mb-1">Vehicle Verifications</h4>
    <p class="text-secondary mb-0">Review driver vehicle documents and approval requests</p>
  </div>
  <x-clear-all :action="route('sections.clear', 'vehicle-verifications')" />
</div>

<div class="card mb-3">
  <div class="card-body py-3">
    <form method="GET" action="{{ route('vehicle-verifications.index') }}">
      <div class="row g-2 align-items-center">
        <div class="col-12 col-md-4">
          <input type="text" name="search" class="form-control"
                 placeholder="Search driver, vehicle, plate..."
                 value="{{ request('search') }}">
        </div>
        <div class="col-12 col-md-3">
          <select class="form-select" name="status" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
            <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Declined</option>
          </select>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-outline-secondary">Filter</button>
          @if(request('search') || request('status'))
            <a href="{{ route('vehicle-verifications.index') }}" class="btn btn-outline-danger ms-1">Clear</a>
          @endif
        </div>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th class="ps-4 py-3">#</th>
            <th class="py-3">Driver</th>
            <th class="py-3">Vehicle</th>
            <th class="py-3">Plate</th>
            <th class="py-3">Owner</th>
            <th class="py-3">Submitted</th>
            <th class="py-3">Status</th>
            <th class="py-3 text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @php $listReturn = request()->fullUrl(); @endphp
          @forelse($verifications as $item)
            <tr>
              <td class="ps-4">{{ $verifications->firstItem() + $loop->index }}</td>
              <td>
                <div class="fw-semibold">{{ $item->user?->name ?? '—' }}</div>
                <small class="text-muted">{{ $item->user?->email }}</small>
              </td>
              <td>
                <div class="fw-semibold">{{ $item->vehicle_name }}</div>
                <small class="text-muted">{{ $item->category?->display_name ?? 'No category' }}</small>
              </td>
              <td><code>{{ $item->license_plate }}</code></td>
              <td>{{ $item->owner_name }}</td>
              <td>{{ $item->created_at?->format('d M Y, h:i A') }}</td>
              <td>
                @if($item->status === 'pending')
                  <span class="badge bg-warning text-dark">Pending</span>
                @elseif($item->status === 'approved')
                  <span class="badge rounded-pill px-3 py-1" style="background:#e8eef4;color:#1f4e79;">Approved</span>
                @else
                  <span class="badge bg-danger">Declined</span>
                @endif
              </td>
              <td class="text-center">
                <div class="action-btns">
                  <a href="{{ route('vehicle-verifications.show', ['vehicleVerification' => $item, 'return' => $listReturn]) }}" class="action-btn action-btn-view" title="View">
                    <i data-lucide="eye"></i>
                  </a>
                  <a href="{{ route('vehicle-verifications.edit', ['vehicleVerification' => $item, 'return' => $listReturn]) }}" class="action-btn action-btn-edit" title="Edit">
                    <i data-lucide="edit-2"></i>
                  </a>
                  <form action="{{ route('vehicle-verifications.destroy', $item) }}" method="POST"
                        class="d-inline" onsubmit="confirmDelete(event, this)">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="action-btn action-btn-delete" title="Delete">
                      <i data-lucide="trash-2"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center py-5 text-muted">No vehicle verifications found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <x-app-pagination :paginator="$verifications" label="vehicle verifications" />
</div>

@endsection
