@extends('layout.master')

@push('style')
<style>
.ud-photo {
  position: relative;
  flex: none;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  overflow: hidden;
  background: #dbe7f7;
  color: #1f4e79;
  font-weight: 600;
}
.ud-photo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.ud-clip { max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.min-w-0 { min-width: 0; }
.ud-section { padding-top: 1rem; margin-top: 1rem; border-top: 1px solid var(--bs-border-color); }
.ud-section h6 { margin-bottom: 0.75rem; font-weight: 600; }
.ud-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem 1.5rem; margin: 0; }
.ud-grid .ud-wide { grid-column: 1 / -1; }
.ud-grid dt { margin-bottom: 0.1rem; color: var(--bs-secondary-color); font-size: 0.8125rem; font-weight: 400; }
.ud-grid dd { margin: 0; font-weight: 500; overflow-wrap: anywhere; }
.ud-child + .ud-child { margin-top: 0.85rem; }
@media (max-width: 1399.98px) {
  .table.ud-table thead th, .table.ud-table tbody td { padding-left: 0.55rem !important; padding-right: 0.55rem !important; }
}
@media (max-width: 575.98px) { .ud-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')

{{-- Page Header --}}
<div class="d-flex justify-content-between align-items-center flex-wrap grid-margin">
  <div>
    <h4 class="mb-1">User Management</h4>
    <p class="text-secondary mb-0">Manage all system users</p>
  </div>
  <x-clear-all :action="route('sections.clear', 'users')">
    @if(request('role'))
      <input type="hidden" name="role" value="{{ request('role') }}">
    @endif
  </x-clear-all>
</div>

{{-- Filters + Add Button --}}
<div class="card mb-3">
  <div class="card-body py-3">
    <form method="GET" action="{{ route('users.index') }}" id="filterForm">
      <div class="row g-2 align-items-center">

        {{-- Search --}}
        <div class="col-12 col-md-4">
          <div class="input-group">
            <div class="input-group-text bg-transparent border-end-0">
              <i data-lucide="search" style="width:16px;height:16px;"></i>
            </div>
            <input type="text" name="search" class="form-control border-start-0 ps-0"
                   id="userSearch" placeholder="Search users..."
                   value="{{ request('search') }}">
          </div>
        </div>

        {{-- Role Filter --}}
        <div class="col-12 col-md-3">
          <select class="form-select" name="role" id="roleFilter" onchange="this.form.submit()">
            <option value="">All Roles</option>
            <option value="Driver" {{ request('role') === 'Driver' ? 'selected' : '' }}>Driver</option>
            <option value="Parent" {{ request('role') === 'Parent' ? 'selected' : '' }}>Parent</option>
            <option value="Self"   {{ request('role') === 'Self'   ? 'selected' : '' }}>Self</option>
          </select>
        </div>

        {{-- Search Button --}}
        <div class="col-auto">
          <button type="submit" class="btn btn-outline-secondary">
            <i data-lucide="filter" style="width:15px;height:15px;" class="me-1"></i> Filter
          </button>
          @if(request('search') || request('role'))
            <a href="{{ route('users.index') }}" class="btn btn-outline-danger ms-1">
              <i data-lucide="x" style="width:15px;height:15px;"></i>
            </a>
          @endif
        </div>

        {{-- Spacer --}}
        <div class="col"></div>

        {{-- Add User Button --}}
        <div class="col-auto">
          <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i data-lucide="plus" class="icon-sm me-1"></i> Add User
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

{{-- Users Table --}}
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 ud-table">
        <thead class="table-light">
          <tr>
            <th class="ps-4 py-3">#</th>
            <th class="py-3">User</th>
            <th class="py-3">Contact</th>
            <th class="py-3">Role</th>
            <th class="py-3">Details</th>
            <th class="py-3">Status</th>
            <th class="py-3">Verified</th>
            <th class="py-3 text-center">Actions</th>
          </tr>
        </thead>
        <tbody id="usersTableBody">

          @forelse($users as $user)
          <tr>
            <td class="ps-4 py-3 text-muted">{{ $users->firstItem() + $loop->index }}</td>
            <td class="py-3">
              <div class="d-flex align-items-center gap-2">
                @include('pickdrop.users.partials.photo', ['size' => 38])
                <div>
                  <div class="fw-semibold">{{ $user->name }}</div>
                  <div class="small text-secondary">{{ $user->email }}</div>
                </div>
              </div>
            </td>
            <td class="py-3">
              @php $address = $user->homeAddress() ?: $user->city?->name; @endphp
              <div>{{ $user->contactPhone() ?: 'No phone' }}</div>
              @if($address)<div class="small text-secondary ud-clip" title="{{ $address }}">{{ $address }}</div>@endif
            </td>
            <td class="py-3">
              @php
                  $roleClass = match(strtolower($user->role)) {
                      'admin'   => 'danger',
                      'driver'  => 'info',
                      'parent'  => 'primary',
                      default   => 'secondary'
                  };
              @endphp
              <span class="badge bg-{{ $roleClass }}-subtle text-{{ $roleClass }}-emphasis">{{ ucfirst($user->role) }}</span>
            </td>
            <td class="py-3">@include('pickdrop.users.partials.summary')</td>
            <td class="py-3">
              @php $accountStatus = trim((string) ($user->status ?? '')); @endphp
              @if(strtolower($accountStatus) === 'active')
                <span class="badge rounded-pill px-3 py-1" style="background:#e8eef4;color:#1f4e79;">Active</span>
              @elseif($accountStatus !== '')
                <span class="badge rounded-pill px-3 py-1" style="background:#f3f4f6;color:#6b7280;">{{ $accountStatus }}</span>
              @else
                <span class="badge rounded-pill px-3 py-1" style="background:#f3f4f6;color:#6b7280;">Pending</span>
              @endif
            </td>
            <td class="py-3">
              @php
                $roleKey = strtolower((string) $user->role);
                $showsVerification = in_array($roleKey, ['driver', 'parent', 'self'], true);
                $kycStatus = $user->kycStatus();
                $verifiedLabel = $user->verificationBadgeLabel();
              @endphp
              @if($showsVerification)
                @if($kycStatus === 'approved')
                  <span class="badge rounded-pill px-3 py-1" style="background:#e8f7ee;color:#157347;">{{ $verifiedLabel }}</span>
                @elseif($kycStatus === 'pending')
                  <span class="badge rounded-pill px-3 py-1" style="background:#fff7e6;color:#b54708;">{{ $verifiedLabel }}</span>
                @elseif($kycStatus === 'rejected')
                  <span class="badge rounded-pill px-3 py-1" style="background:#fdecec;color:#b42318;">{{ $verifiedLabel }}</span>
                @else
                  <span class="badge rounded-pill px-3 py-1" style="background:#fdecec;color:#b42318;">{{ $verifiedLabel }}</span>
                @endif
              @else
                <span class="text-muted">—</span>
              @endif
            </td>
            <td class="py-3 text-center">
              @php
                $userPayload = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'status' => $user->status,
                    'phone' => $user->contactPhone(),
                    'address' => $user->homeAddress(),
                    'can_verify' => $showsVerification && $kycStatus !== 'approved',
                ];
              @endphp
              <template id="user-details-{{ $user->id }}">@include('pickdrop.users.partials.details')</template>
              <div class="action-btns">
                <button type="button" class="action-btn action-btn-view" title="View"
                        onclick="openViewModal(event, {{ json_encode($userPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }}, {{ json_encode($verifiedLabel, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }})">
                  <i data-lucide="eye"></i>
                </button>
                <button type="button" class="action-btn action-btn-edit" title="Edit"
                        onclick="openEditModal(event, {{ json_encode($userPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) }})">
                  <i data-lucide="edit-2"></i>
                </button>
                <form action="{{ route('users.destroy', $user->id) }}" method="POST"
                      onsubmit="confirmDelete(event, this)">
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
            <td colspan="8" class="text-center py-5">
              <div class="mb-3 text-muted">
                <i data-lucide="users" style="width:48px;height:48px;opacity:0.4;"></i>
              </div>
              <h6 class="text-secondary">No Users Found</h6>
              <p class="text-muted small mb-0">Try adjusting your search or filters.</p>
            </td>
          </tr>
          @endforelse

        </tbody>
      </table>
    </div>
  </div>

  <x-app-pagination :paginator="$users" label="users" />
</div>


{{-- ========== ADD USER MODAL ========== --}}
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="addUserModalLabel">Add New User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pt-2">
        <form action="{{ route('users.store') }}" method="POST">
          @csrf
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" placeholder="Enter full name" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control" placeholder="Enter email address" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
              <select name="role" class="form-select" required>
                <option value="">Select role</option>
                <option value="Driver">Driver</option>
                <option value="Parent">Parent</option>
                <option value="Self">Self</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
              <select name="status" class="form-select" required>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
                <option value="Pending">Pending</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Phone Number</label>
              <input type="tel" name="phone" class="form-control" maxlength="50" placeholder="03XXXXXXXXX">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Address</label>
              <input type="text" name="address" class="form-control" maxlength="500" placeholder="House, street, area, city">
            </div>
            <div class="col-12">
              <label for="addUserPassword" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
              <div class="password-field">
                <input
                  type="password"
                  name="password"
                  id="addUserPassword"
                  class="form-control"
                  placeholder="Enter password"
                  required
                  autocomplete="new-password"
                >
                <button class="password-toggle" type="button" id="toggleAddUserPassword" aria-label="Show password">
                  <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-4.97"/><path d="m2 2 20 20"/></svg>
                </button>
              </div>
            </div>
          </div>
          <div class="modal-footer border-0 pt-4 pb-0 px-0">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary px-4">Add User</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ========== EDIT USER MODAL ========== --}}
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="editUserModalLabel">Edit User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pt-2">
        <form id="editUserForm" method="POST">
          @csrf
          @method('PUT')
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
              <input type="text" name="name" id="editUserName" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
              <input type="email" name="email" id="editUserEmail" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
              <select name="role" id="editUserRole" class="form-select" required>
                <option value="Driver">Driver</option>
                <option value="Parent">Parent</option>
                <option value="Self">Self</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
              <select name="status" id="editUserStatus" class="form-select" required>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
                <option value="Pending">Pending</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Phone Number</label>
              <input type="tel" name="phone" id="editUserPhone" class="form-control" maxlength="50" placeholder="03XXXXXXXXX">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Address</label>
              <input type="text" name="address" id="editUserAddress" class="form-control" maxlength="500" placeholder="House, street, area, city">
            </div>
            <div class="col-12">
              <label for="editUserPassword" class="form-label fw-semibold">Password
                <small class="text-muted fw-normal">(Leave blank to keep current)</small>
              </label>
              <div class="password-field">
                <input
                  type="password"
                  name="password"
                  id="editUserPassword"
                  class="form-control"
                  placeholder="Update password (optional)"
                  autocomplete="new-password"
                >
                <button class="password-toggle" type="button" id="toggleEditUserPassword" aria-label="Show password">
                  <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-4.97"/><path d="m2 2 20 20"/></svg>
                </button>
              </div>
            </div>
          </div>
        </form>
        <div class="modal-footer border-0 pt-4 pb-0 px-0">
          <form id="editVerifyUserForm" method="POST" class="d-none me-auto">
            @csrf
            <button type="submit" class="btn btn-primary">Verify</button>
          </form>
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary px-4" form="editUserForm">Save Changes</button>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- ========== VIEW USER MODAL ========== --}}
<div class="modal fade" id="viewUserModal" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="viewUserModalLabel">User Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="viewUserBody"></div>
      <div class="modal-footer">
        <form id="verifyUserForm" method="POST" class="d-none"
              onsubmit="return confirmAction(event, this, 'Mark this user as verified?')">
          @csrf
          <button type="submit" class="btn btn-primary">Verify</button>
        </form>
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@endsection

@push('custom-scripts')
<script>
  @if(session('success'))
  Swal.fire({
      icon: 'success', title: 'Success', text: "{{ session('success') }}",
      toast: true, position: 'top-end', showConfirmButton: false,
      timer: 3000, timerProgressBar: true
  });
  @endif

  // Submit search on Enter key
  document.getElementById('userSearch').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      document.getElementById('filterForm').submit();
    }
  });

  // Add / Edit User: show / hide password (inline SVG eye / eye-off)
  function bindPasswordToggle(passwordId, toggleId, modalId) {
    const passwordField = document.getElementById(passwordId);
    const togglePassword = document.getElementById(toggleId);
    const modal = modalId ? document.getElementById(modalId) : null;

    if (!passwordField || !togglePassword) {
      return;
    }

    function setVisible(isVisible) {
      passwordField.setAttribute('type', isVisible ? 'text' : 'password');
      togglePassword.classList.toggle('is-visible', isVisible);
      togglePassword.setAttribute('aria-label', isVisible ? 'Hide password' : 'Show password');
    }

    togglePassword.addEventListener('click', function () {
      setVisible(passwordField.getAttribute('type') === 'password');
    });

    if (modal) {
      modal.addEventListener('hidden.bs.modal', function () {
        passwordField.value = '';
        setVisible(false);
      });
    }
  }

  bindPasswordToggle('addUserPassword', 'toggleAddUserPassword', 'addUserModal');
  bindPasswordToggle('editUserPassword', 'toggleEditUserPassword', 'editUserModal');

  // Edit Modal
  const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
  const viewUserModal = new bootstrap.Modal(document.getElementById('viewUserModal'));

  function openViewModal(event, user, verifiedLabel) {
    event.preventDefault();
    document.getElementById('viewUserBody').replaceChildren(document.getElementById('user-details-' + user.id).content.cloneNode(true));
    const verifyForm = document.getElementById('verifyUserForm');
    if (verifyForm) {
      const canVerify = verifiedLabel && verifiedLabel !== 'Verified';
      verifyForm.classList.toggle('d-none', !canVerify);
      verifyForm.action = userUpdateBase + '/' + user.id + '/verify';
    }
    viewUserModal.show();
  }

  const userUpdateBase = @json(rtrim(url('/users'), '/'));

  function selectSavedValue(select, value) {
    const wanted = (value || '').toString().trim().toLowerCase();
    const match = Array.from(select.options).find(function (option) {
      return option.value.toLowerCase() === wanted;
    });
    select.value = match ? match.value : '';
  }

  function openEditModal(event, user) {
    event.preventDefault();
    document.getElementById('editUserName').value    = user.name    || '';
    document.getElementById('editUserEmail').value   = user.email   || '';
    selectSavedValue(document.getElementById('editUserRole'), user.role || 'Parent');
    selectSavedValue(document.getElementById('editUserStatus'), user.status || 'Active');
    document.getElementById('editUserPhone').value   = user.phone   || '';
    document.getElementById('editUserAddress').value = user.address || '';
    const editPassword = document.getElementById('editUserPassword');
    const editToggle = document.getElementById('toggleEditUserPassword');
    if (editPassword) {
      editPassword.value = '';
      editPassword.setAttribute('type', 'password');
    }
    if (editToggle) {
      editToggle.classList.remove('is-visible');
      editToggle.setAttribute('aria-label', 'Show password');
    }
    document.getElementById('editUserForm').action   = userUpdateBase + '/' + user.id;
    const editVerifyForm = document.getElementById('editVerifyUserForm');
    if (editVerifyForm) {
      editVerifyForm.classList.toggle('d-none', !user.can_verify);
      editVerifyForm.action = userUpdateBase + '/' + user.id + '/verify';
      editVerifyForm.onsubmit = function (event) {
        return confirmAction(event, editVerifyForm, 'Mark ' + (user.name || 'this user') + ' as verified?');
      };
    }
    editModal.show();
  }

  // Delete Confirmation
  function confirmDelete(event, form) {
    event.preventDefault();
    Swal.fire({
      title: 'Are you sure?', text: "You won't be able to revert this!",
      icon: 'warning', showCancelButton: true,
      confirmButtonColor: '#d33', cancelButtonColor: '#6c757d',
      confirmButtonText: 'Yes, delete it!'
    }).then(result => { if (result.isConfirmed) form.submit(); });
  }
</script>
@endpush
