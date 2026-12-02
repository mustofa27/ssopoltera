<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordPolicyService
{
    public function passwordRule(): Password
    {
        $policy = config('security.password_policy', []);
        $rule = Password::min((int) ($policy['min_length'] ?? 10));

        if ($policy['require_letters'] ?? true) {
            $rule = $rule->letters();
        }

        if ($policy['require_mixed_case'] ?? true) {
            $rule = $rule->mixedCase();
        }

        if ($policy['require_numbers'] ?? true) {
            $rule = $rule->numbers();
        }

        if ($policy['require_symbols'] ?? true) {
            $rule = $rule->symbols();
        }

        return $rule;
    }

    public function isReused(User $user, string $plainPassword): bool
    {
        if (! empty($user->password) && Hash::check($plainPassword, (string) $user->password)) {
            return true;
        }

        $historyCount = (int) config('security.password_policy.history_count', 5);

        if ($historyCount <= 0) {
            return false;
        }

        $historyHashes = DB::table('user_password_histories')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit($historyCount)
            ->pluck('password');

        foreach ($historyHashes as $hash) {
            if (Hash::check($plainPassword, (string) $hash)) {
                return true;
            }
        }

        return false;
    }

    public function recordHistory(User $user): void
    {
        if (empty($user->password)) {
            return;
        }

        DB::table('user_password_histories')->insert([
            'user_id' => $user->id,
            'password' => $user->password,
            'password_changed_at' => $user->password_changed_at ?? now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $historyCount = (int) config('security.password_policy.history_count', 5);

        if ($historyCount <= 0) {
            return;
        }

        $idsToKeep = DB::table('user_password_histories')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit($historyCount)
            ->pluck('id');

        if ($idsToKeep->isEmpty()) {
            return;
        }

        DB::table('user_password_histories')
            ->where('user_id', $user->id)
            ->whereNotIn('id', $idsToKeep)
            ->delete();
    }
}
