<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class StaffInvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitation = StaffInvitation::query()
            ->with(['store', 'inviter'])
            ->where('token', $token)
            ->firstOrFail();

        $isValid = $invitation->isPending();
        $emailTaken = User::query()->where('email', $invitation->email)->exists();

        return view('auth.accept-invitation', compact('invitation', 'isValid', 'emailTaken'));
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = StaffInvitation::query()
            ->where('token', $token)
            ->firstOrFail();

        if (! $invitation->isPending()) {
            return back()->with('error', 'Undangan staff ini sudah kedaluwarsa, dicabut, atau telah digunakan.');
        }

        if (User::query()->where('email', $invitation->email)->exists()) {
            return back()->with('error', 'Email ini sudah terdaftar sebagai akun lain. Undangan staff tidak dapat menimpa akun pelanggan yang ada.');
        }

        $roleEnum = UserRole::tryFrom($invitation->role);
        if (! $roleEnum || ! $roleEnum->isStaff()) {
            return back()->with('error', 'Role undangan tidak valid.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($invitation, $validated): User {
            $locked = StaffInvitation::query()->whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                abort(422, 'Undangan tidak lagi berlaku.');
            }

            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $locked->email,
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => $locked->role,
                'is_active' => true,
                'assigned_store_id' => $locked->store_id,
            ]);

            $locked->update(['accepted_at' => now()]);

            return $user;
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')
            ->with('success', "Akun tim internal berhasil diaktifkan sebagai {$user->roleLabel()}. Selamat bergabung di TaniKita OMS!");
    }
}
