<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AuditLogger;
use App\Support\PasswordPolicyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly PasswordPolicyService $passwordPolicy
    ) {}

    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->microsoft_id) {
            return redirect()->route('profile.edit')->with('error', 'Profile fields are managed by Microsoft 365 and cannot be edited here.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        AuditLogger::log(
            event: 'profile.update',
            action: 'updated',
            request: $request,
            userId: $user->id,
            targetType: User::class,
            targetId: $user->id,
            targetLabel: $user->email,
            metadata: ['fields' => ['name', 'email']]
        );

        return redirect()->route('profile.edit')->with('success', 'Profile updated successfully.');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (empty($user->password)) {
            return redirect()->route('profile.edit')->with('error', 'Password management for this account is handled through Microsoft 365.');
        }

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', $this->passwordPolicy->passwordRule()],
        ]);

        if (! Hash::check((string) $request->input('current_password'), (string) $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $newPassword = (string) $request->input('password');

        if ($this->passwordPolicy->isReused($user, $newPassword)) {
            return back()->withErrors(['password' => 'Password cannot match your recent password history.']);
        }

        $user->update([
            'password' => $newPassword,
            'password_changed_at' => now(),
        ]);

        $this->passwordPolicy->recordHistory($user);
        $request->session()->regenerate();

        AuditLogger::log(
            event: 'profile.update',
            action: 'password_changed',
            request: $request,
            userId: $user->id,
            targetType: User::class,
            targetId: $user->id,
            targetLabel: $user->email,
        );

        return redirect()->route('profile.edit')->with('success', 'Password changed successfully.');
    }
}
