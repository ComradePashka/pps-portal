<?php

namespace App\Actions\Fortify;

use App\Http\Middleware\EnsureSessionIsValidForSite;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class UpdateUserPassword implements UpdatesUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and update the user's password, ending all their other sessions.
     *
     * @param  array<string, string>  $input
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => $this->passwordRules(),
        ])->validateWithBag('updatePassword');

        $user->forceFill(['password' => $input['password']])->save();
        $user->revokeAllSessions();

        session()->put(EnsureSessionIsValidForSite::EPOCH, $user->session_epoch);
    }
}
