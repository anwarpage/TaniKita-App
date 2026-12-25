<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\StaffInvitation;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(): View
    {
        $staffMembers = User::query()
            ->with('assignedStore')
            ->whereIn('role', UserRole::staffValues())
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'store_manager' THEN 2 WHEN 'b2b_manager' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $invitations = StaffInvitation::query()
            ->with(['store', 'inviter'])
            ->latest()
            ->limit(30)
            ->get();

        $stores = Store::query()->where('is_active', true)->orderBy('id')->get();
        $staffRoles = UserRole::staffRoles();

        return view('admin.team.index', compact('staffMembers', 'invitations', 'stores', 'staffRoles'));
    }

    public function invite(Request $request): RedirectResponse
    {
        if ($this->isPublicDemoLocked()) {
            return back()->with('error', 'Undangan staff baru dinonaktifkan pada mode demo publik.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'role' => ['required', 'in:'.implode(',', UserRole::staffValues())],
            'store_id' => ['nullable', 'exists:stores,id'],
        ]);

        $email = strtolower(trim($validated['email']));

        if (User::query()->where('email', $email)->exists()) {
            return back()->with('error', "Email {$email} sudah terdaftar di sistem (pelanggan/staff). Gunakan email kerja baru untuk mengundang staff.");
        }

        // Revoke any previous pending invitation to the same email
        StaffInvitation::query()
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $invitation = StaffInvitation::query()->create([
            'email' => $email,
            'name' => $validated['name'],
            'role' => $validated['role'],
            'store_id' => $validated['store_id'] ?: null,
            'token' => Str::random(48),
            'invited_by' => $request->user()->id,
            'expires_at' => now()->addHours(48),
        ]);

        $inviteUrl = route('staff.invitation.show', $invitation->token);

        return back()
            ->with('success', "Undangan staff untuk {$invitation->name} ({$invitation->roleEnum()?->label()}) berhasil dibuat!")
            ->with('latest_invite_url', $inviteUrl);
    }

    public function revokeInvitation(StaffInvitation $invitation): RedirectResponse
    {
        if ($this->isPublicDemoLocked()) {
            return back()->with('error', 'Pencabutan undangan staff dinonaktifkan pada mode demo publik.');
        }

        if ($invitation->accepted_at !== null) {
            return back()->with('error', 'Undangan yang sudah diterima tidak dapat dicabut.');
        }

        $invitation->update(['revoked_at' => now()]);

        return back()->with('success', "Undangan untuk {$invitation->email} telah dicabut.");
    }

    public function updateStaff(Request $request, User $user): RedirectResponse
    {
        if ($this->isPublicDemoLocked()) {
            return back()->with('error', 'Perubahan role atau status akun tim dinonaktifkan pada mode demo publik.');
        }

        if (! $user->isStaff()) {
            return back()->with('error', 'Akun pelanggan tidak dapat diubah menjadi staff. Gunakan fitur Undang Staff.');
        }

        $validated = $request->validate([
            'role' => ['required', 'in:'.implode(',', UserRole::staffValues())],
            'assigned_store_id' => ['nullable', 'exists:stores,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $nextActive = (bool) ($validated['is_active'] ?? false);

        if ($request->user()->id === $user->id && ($validated['role'] !== UserRole::SuperAdmin->value || ! $nextActive)) {
            return back()->with('error', 'Anda tidak dapat menurunkan role atau menonaktifkan akun Super Admin Anda sendiri.');
        }

        $isDemotingOrDeactivatingSuperAdmin = $user->isSuperAdmin()
            && ($validated['role'] !== UserRole::SuperAdmin->value || ! $nextActive);

        if ($isDemotingOrDeactivatingSuperAdmin) {
            $activeSuperAdmins = User::query()
                ->where('role', UserRole::SuperAdmin->value)
                ->where('is_active', true)
                ->count();

            if ($activeSuperAdmins <= 1) {
                return back()->with('error', 'Minimal harus ada 1 Super Admin yang aktif.');
            }
        }

        $user->update([
            'role' => $validated['role'],
            'assigned_store_id' => $validated['assigned_store_id'] ?: null,
            'is_active' => $nextActive,
        ]);

        return back()->with('success', "Hak akses tim internal {$user->name} berhasil diperbarui.");
    }

    private function isPublicDemoLocked(): bool
    {
        return app()->isProduction() && (bool) config('app.demo_mode');
    }
}
