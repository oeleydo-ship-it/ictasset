<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user()->load(['department', 'location', 'roles', 'activeTeams']);

        $recentActivity = AuditLog::where('user_id', $user->id)
            ->latest()
            ->take(15)
            ->get();

        return view('profile.show', compact('user', 'recentActivity'));
    }

    public function edit()
    {
        $user = auth()->user()->load(['department', 'location']);
        return view('profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone'     => 'nullable|string|max:20',
            'job_title' => 'nullable|string|max:255',
        ]);

        $oldValues = $user->only(['name', 'email', 'phone', 'job_title']);

        $user->update($validated);

        AuditLog::log('profile_updated', $user, "Profile updated by {$user->name}", $oldValues, $validated);

        return redirect()->route('profile.show')->with('success', 'Profile updated successfully.');
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        ]);

        $user = auth()->user();

        // Delete old avatar
        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar' => $path]);

        AuditLog::log('avatar_updated', $user, "Avatar updated by {$user->name}");

        return redirect()->route('profile.show')->with('success', 'Avatar updated successfully.');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update([
            'password'            => $request->password,
            'password_changed_at' => now(),
        ]);

        AuditLog::log('password_changed', $user, "Password changed by {$user->name}");

        return redirect()->route('profile.show')->with('success', 'Password changed successfully.');
    }
}
