<?php

namespace App\Http\Controllers\Portal;

use App\Actions\JoinBrand;
use App\Enums\BrandRole;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandInvitation;
use App\Models\User;
use App\Notifications\BrandInvitationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function store(Request $request, Brand $brand): RedirectResponse
    {
        Gate::authorize('manage', $brand);
        $email = Str::lower($request->validate(['email' => ['required', 'email', 'max:255']])['email']);
        $token = Str::random(64);

        $brand->invitations()->pending()->where('email', $email)->delete();
        $brand->invitations()->create([
            'invited_by_user_id' => $request->user()->id,
            'email' => $email,
            'role' => BrandRole::Contributor,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(14),
        ]);

        Notification::route('mail', $email)->notify(
            new BrandInvitationNotification($brand->name, route('invitations.show', $token)),
        );

        return back()->with('status', "Invitation sent to {$email}.");
    }

    public function show(Request $request, string $token): Response
    {
        $invitation = BrandInvitation::findPending($token) ?? abort(404);

        return Inertia::render('portal/Invitation', [
            'brandName' => $invitation->brand->name,
            'email' => $invitation->email,
            'agreement' => config('portal.collaboration_agreement'),
            'matches' => $this->isFor($invitation, $request->user()),
            'verified' => $request->user()->hasVerifiedEmail(),
        ]);
    }

    public function accept(Request $request, string $token, JoinBrand $join): RedirectResponse
    {
        $invitation = BrandInvitation::findPending($token) ?? abort(404);
        abort_unless($this->isFor($invitation, $request->user()) && $request->user()->hasVerifiedEmail(), 403);

        $request->validate([
            'agree' => ['accepted'],
            'version' => ['required', 'in:'.config('portal.collaboration_agreement.version')],
        ]);

        $join->handle($request->user(), $invitation);

        return redirect()->route('workspace.show', $invitation->brand)->with('status', "Welcome to {$invitation->brand->name}.");
    }

    private function isFor(BrandInvitation $invitation, User $user): bool
    {
        return Str::lower($user->email) === $invitation->email;
    }
}
