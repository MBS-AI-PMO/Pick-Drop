<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\User;
use App\Models\Notification;
use App\Support\AppPagination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = User::with([
                'city',
                'driverVerification',
                'parentSelfVerification',
                'vehicleVerification.category',
                'assignedVehicle.category',
                'students.school',
                'commuteProfile.pickupArea',
                'commuteProfile.dropArea',
            ])
                ->withCount(['pickupRequests', 'driverPickupRequests'])
                ->whereNotIn('role', ['Admin', 'Super Admin']);

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('details', 'like', "%{$search}%");
                });
            }

            if ($request->filled('role')) {
                $query->where('role', $request->role);
            }

            $users = $query->paginate(AppPagination::PER_PAGE)->withQueryString();

            $areaIds = $users->pluck('service_areas')->filter()->flatten()->unique();
            $areaNames = $areaIds->isEmpty() ? collect() : Area::whereIn('id', $areaIds)->pluck('name', 'id');

            return view('pickdrop.users.index', compact('users', 'areaNames'));
        } catch (\Throwable $e) {
            Log::error('Failed to load users index', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Failed to load users: ' . friendly_error($e));
        }
    }

    public function store(Request $request)
    {
        $this->mergeCanonicalRoleAndStatus($request);

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role'     => ['required', 'in:Driver,Parent,Self'],
            'status'   => ['required', 'in:Active,Inactive,Pending'],
            'phone'    => ['nullable', 'string', 'max:50', 'unique:users,phone'],
            'address'  => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $user = User::create([
    'name'     => $request->name,
    'email'    => $request->email,
    'password' => Hash::make($request->password),
    'role'     => $request->role,
    'status'   => $request->status,
    'phone'    => $request->input('phone') ?: null,
    'details'  => $this->contactDetails([], $request),
]);
Notification::create([
    'title' => 'New User',
    'message' => $user->name . ' has been added.',
    'type' => 'success',
]);

            return redirect()->route('users.index')->with('success', 'User added successfully!');
        } catch (\Throwable $e) {
            Log::error('Failed to create user', [
                'email' => $request->email,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create user: ' . friendly_error($e));
        }
    }

    public function update(Request $request, User $user)
    {
        if ($user->isPanelAdmin()) {
            return redirect()->route('users.index')->with('error', 'Admin accounts cannot be updated from here.');
        }
        $this->mergeCanonicalRoleAndStatus($request);

        $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role'    => ['required', 'in:Driver,Parent,Self'],
            'status'  => ['required', 'in:Active,Inactive,Pending'],
            'phone'   => ['nullable', 'string', 'max:50', Rule::unique('users', 'phone')->ignore($user->id)],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $data = $request->only(['name', 'email', 'role', 'status']);
        $data['phone'] = $request->input('phone') ?: null;
        $data['details'] = $this->contactDetails($user->details, $request);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        try {
            $user->update($data);
            Notification::create([
    'title' => 'User Updated',
    'message' => $user->name . ' profile has been updated.',
    'type' => 'info',
]);

            return redirect()->route('users.index')->with('success', 'User updated successfully!');
        } catch (\Throwable $e) {
            Log::error('Failed to update user', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update user: ' . friendly_error($e));
        }
    }

    public function verify(Request $request, User $user)
    {
        if ($user->isPanelAdmin()) {
            return redirect()->route('users.index')->with('error', 'Admin accounts cannot be verified from here.');
        }

        try {
            $now = now();

            $user->forceFill([
                'email_verified_at' => $user->email_verified_at ?? $now,
                'phone_verified_at' => filled($user->phone) ? ($user->phone_verified_at ?? $now) : $user->phone_verified_at,
                'admin_verified_at' => $user->admin_verified_at ?? $now,
            ])->save();

            if ($user->isParentSelf()) {
                $verification = $user->parentSelfVerification;
                if ($verification && strcasecmp((string) $verification->status, 'approved') !== 0) {
                    $verification->update([
                        'status' => 'approved',
                        'rejection_reason' => null,
                        'reviewed_by' => $request->user()?->id,
                        'reviewed_at' => $now,
                    ]);
                }
            } else {
                $verification = $user->driverVerification;
                if ($verification && strcasecmp((string) $verification->status, 'approved') !== 0) {
                    $verification->update([
                        'status' => 'approved',
                        'rejection_reason' => null,
                        'reviewed_by' => $request->user()?->id,
                        'reviewed_at' => $now,
                    ]);
                }
            }

            $user->refresh();

            Notification::create([
                'title' => 'User Verified',
                'message' => $user->name . ' has been verified.',
                'type' => 'success',
            ]);

            return redirect()->back()->with('success', $user->name . ' is now verified.');
        } catch (\Throwable $e) {
            Log::error('Failed to verify user', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Failed to verify user: ' . friendly_error($e));
        }
    }

    public function destroy(User $user)
    {
        if ($user->isPanelAdmin()) {
            return redirect()->route('users.index')->with('error', 'Admin accounts cannot be deleted from here.');
        }
        try {
            $user->delete();
            Notification::create([
    'title' => 'User Deleted',
    'message' => $user->name . ' has been deleted.',
    'type' => 'danger',
]);
            return redirect()->route('users.index')->with('success', 'User deleted successfully!');
        } catch (\Throwable $e) {
            Log::error('Failed to delete user', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return redirect()->route('users.index')->with('error', 'Failed to delete user: ' . friendly_error($e));
        }
    }

    /**
     * Puts phone and address where the mobile apps read them, keeping anything else already saved.
     *
     * @return array<string, mixed>
     */
    private function contactDetails(mixed $current, Request $request): array
    {
        $details = is_array($current) ? $current : (filled($current) ? ['note' => $current] : []);
        $address = $request->input('address') ?: null;

        if ($request->input('role') === 'Driver') {
            $details['home_address'] = $address;
        } else {
            $details['address'] = $address;
            $details['contact'] = $request->input('phone') ?: null;
        }

        return $details;
    }

    private function mergeCanonicalRoleAndStatus(Request $request): void
    {
        $roles = [
            'driver' => 'Driver',
            'parent' => 'Parent',
            'self' => 'Self',
        ];
        $statuses = [
            'active' => 'Active',
            'inactive' => 'Inactive',
            'pending' => 'Pending',
        ];

        $roleKey = strtolower(trim((string) $request->input('role')));
        $statusKey = strtolower(trim((string) $request->input('status', 'active')));

        $request->merge([
            'role' => $roles[$roleKey] ?? $request->input('role'),
            'status' => $statuses[$statusKey] ?? ($request->input('status') ?: 'Active'),
        ]);
    }
}
