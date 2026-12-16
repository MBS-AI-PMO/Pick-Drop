@extends('layout.master')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap grid-margin">
  <div>
    <h4 class="mb-1">Complaints</h4>
    <p class="text-secondary mb-0">Parent, self, and driver reports including delays</p>
  </div>
  <div class="d-flex gap-2">
    <x-clear-all :action="route('issues.clear')" />
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addIssueTitleModal">
      <i data-lucide="plus" class="icon-sm me-1"></i> Add issue title
    </button>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
      <div>
        <h6 class="mb-1">Issue titles <span class="pd-title-count">{{ $titles->count() }}</span></h6>
        <p class="text-secondary small mb-0">Choices shown in the parent and self app issue dropdown.</p>
      </div>
    </div>
    @if($titles->isEmpty())
      <p class="text-muted mb-0">No titles yet. Add one so the app dropdown is not empty.</p>
    @else
      <ul class="pd-title-list list-unstyled mb-0" id="pdTitleList">
        @foreach($titles as $title)
          <li class="pd-title-item{{ $loop->iteration > 6 ? ' is-extra' : '' }}">
            <span class="pd-title-num">{{ $loop->iteration }}</span>
            <span class="pd-title-text" title="{{ $title->title }}">{{ $title->title }}</span>
            <form method="POST" action="{{ route('issues.titles.destroy', $title) }}" class="ms-auto" onsubmit="return confirmAction(event, this, 'Remove this title from the app dropdown?')">
              @csrf
              @method('DELETE')
              <button type="submit" class="pd-title-del" title="Remove" aria-label="Remove {{ $title->title }}">
                <i data-lucide="trash-2" style="width:14px;height:14px;"></i>
              </button>
            </form>
          </li>
        @endforeach
      </ul>
      @if($titles->count() > 6)
        <button type="button" class="pd-title-more" id="pdTitleMore" aria-expanded="false" data-more="{{ $titles->count() - 6 }}">+{{ $titles->count() - 6 }} more</button>
      @endif
    @endif
  </div>
</div>

<style>
  .pd-title-count { display: inline-block; margin-left: 6px; padding: 1px 8px; border-radius: 999px; background: #eef1f5; color: #5b6575; font-size: 11px; font-weight: 600; vertical-align: middle; }
  .pd-title-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 8px; }
  .pd-title-list:not(.is-open) .pd-title-item.is-extra { display: none; }
  .pd-title-more { margin-top: 12px; padding: 4px 14px; border: 1px dashed #cfd6e0; border-radius: 999px; background: transparent; color: #1f4e79; font-size: 12.5px; font-weight: 500; }
  .pd-title-more:hover { background: #f3f6fa; }
  .pd-title-item { display: flex; align-items: center; gap: 10px; min-width: 0; padding: 8px 8px 8px 10px; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff; transition: border-color .15s ease, background-color .15s ease; }
  .pd-title-item:hover { border-color: #cfd6e0; background: #fafbfc; }
  .pd-title-num { flex: 0 0 22px; height: 22px; border-radius: 6px; background: #eef1f5; color: #5b6575; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; }
  .pd-title-text { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; font-weight: 500; }
  .pd-title-del { display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border: 0; border-radius: 6px; background: transparent; color: #9aa3b2; opacity: 0; transition: opacity .15s ease, background-color .15s ease, color .15s ease; }
  .pd-title-item:hover .pd-title-del, .pd-title-del:focus-visible { opacity: 1; }
  .pd-title-del:hover { background: rgba(229, 72, 77, .1); color: #e5484d; }
  @media (hover: none) { .pd-title-del { opacity: 1; } }
  html[data-bs-theme="dark"] .pd-title-item { background: #1e2129; border-color: rgba(255,255,255,.08); }
  html[data-bs-theme="dark"] .pd-title-item:hover { background: #242833; }
  html[data-bs-theme="dark"] .pd-title-num, html[data-bs-theme="dark"] .pd-title-count { background: rgba(255,255,255,.08); color: #aab3c2; }
</style>

<div class="modal fade" id="addIssueTitleModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="{{ route('issues.titles.store') }}">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Add issue title</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label">Title</label>
          <input type="text" name="title" class="form-control" value="{{ old('title') }}" required maxlength="120" placeholder="e.g. Driver is late">
          <div class="form-text">This is the option parents see when they report an issue.</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Add title</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  @php $all = max(1, (int) $counts['all']); @endphp
  <div class="col-sm-6 col-xl-3">
    <a href="{{ route('issues.index') }}" class="dashboard-stat-link">
      <div class="card dashboard-stat-card h-100">
        <div class="card-body">
          <x-stat-ring :percent="$counts['all'] > 0 ? 100 : 0" tone="blue" />
          <div>
            <h3>{{ number_format($counts['all']) }}</h3>
            <p class="dashboard-stat-label">All</p>
          </div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-sm-6 col-xl-3">
    <a href="{{ route('issues.index', ['status' => 'open']) }}" class="dashboard-stat-link">
      <div class="card dashboard-stat-card h-100">
        <div class="card-body">
          <x-stat-ring :percent="($counts['open'] / $all) * 100" tone="orange" />
          <div>
            <h3>{{ number_format($counts['open']) }}</h3>
            <p class="dashboard-stat-label">Open</p>
          </div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-sm-6 col-xl-3">
    <a href="{{ route('issues.index', ['status' => 'in_progress']) }}" class="dashboard-stat-link">
      <div class="card dashboard-stat-card h-100">
        <div class="card-body">
          <x-stat-ring :percent="($counts['in_progress'] / $all) * 100" tone="teal" />
          <div>
            <h3>{{ number_format($counts['in_progress']) }}</h3>
            <p class="dashboard-stat-label">In progress</p>
          </div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-sm-6 col-xl-3">
    <a href="{{ route('issues.index', ['status' => 'resolved']) }}" class="dashboard-stat-link">
      <div class="card dashboard-stat-card h-100">
        <div class="card-body">
          <x-stat-ring :percent="($counts['resolved'] / $all) * 100" tone="green" />
          <div>
            <h3>{{ number_format($counts['resolved']) }}</h3>
            <p class="dashboard-stat-label">Resolved</p>
          </div>
        </div>
      </div>
    </a>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body py-3">
    <form method="GET" action="{{ route('issues.index') }}">
      <div class="row g-2 align-items-center">
        <div class="col-12 col-md-4">
          <input type="text" name="search" class="form-control" placeholder="Search subject, user..."
                 value="{{ request('search') }}">
        </div>
        <div class="col-12 col-md-2">
          <select class="form-select" name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach(['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $value => $label)
              <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12 col-md-2">
          <select class="form-select" name="type" onchange="this.form.submit()">
            <option value="">All types</option>
            @foreach(['general', 'delay', 'breakdown'] as $type)
              <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ ucfirst($type) }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-outline-secondary">Filter</button>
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
            <th class="py-3">Reported by</th>
            <th class="py-3">Type</th>
            <th class="py-3">Subject</th>
            <th class="py-3">Request</th>
            <th class="py-3">Status</th>
            <th class="py-3 text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($issues as $item)
            <tr>
              <td class="ps-4">{{ $item->id }}</td>
              <td>{{ $item->user?->name ?? '—' }}</td>
              <td>{{ ucfirst($item->type ?: 'general') }}</td>
              <td>{{ $item->subject }}</td>
              <td>
                @if($item->pickup_request_id)
                  <a href="{{ route('pickup-requests.show', $item->pickup_request_id) }}">#{{ $item->pickup_request_id }}</a>
                @else
                  —
                @endif
              </td>
              <td>{{ $item->statusLabel() }}</td>
              <td class="text-center">
                <div class="action-btns">
                  <a href="{{ route('issues.show', $item) }}" class="action-btn action-btn-view" title="View">
                    <i data-lucide="eye"></i>
                  </a>
                  <form action="{{ route('issues.destroy', $item) }}" method="POST"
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
            <tr><td colspan="7" class="text-center py-5 text-muted">No complaints found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <x-app-pagination :paginator="$issues" label="complaints" />
</div>

@endsection

@push('custom-scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('pdTitleMore');
  var list = document.getElementById('pdTitleList');
  if (!btn || !list) return;
  btn.addEventListener('click', function () {
    var open = list.classList.toggle('is-open');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.textContent = open ? 'Show less' : '+' + btn.dataset.more + ' more';
  });
});
</script>
@endpush
