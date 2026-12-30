<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * The reset link proves control of the mailbox. If the address was never
     * verified, someone else may have created the account, so any social sign-in
     * they attached is removed.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, ['password' => $this->passwordRules()])->validate();

        DB::transaction(function () use ($user, $input): void {
            if (! $user->hasVerifiedEmail()) {
                $user->socialAccounts()->delete();
                $user->email_verified_at = now();
            }

            $user->forceFill(['password' => $input['password']])->save();
            $user->revokeAllSessions();
        });
    }
}
