<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

// The only way to create an investor account without staff typing a password: a personal, expiring link.
class InvitationController extends Controller
{
    public function show(string $token)
    {
        $invitation = Invitation::findByToken($token);
        $state = $this->state($invitation);

        return $state === 'open'
            ? view('portal.invitation', ['invitation' => $invitation, 'token' => $token])
            : view('portal.invitation-status', ['state' => $state]);
    }

    public function accept(Request $r, string $token)
    {
        if ($this->state(Invitation::findByToken($token)) !== 'open') {
            return redirect("/portal/invitations/{$token}");
        }
        $data = $r->validate([
            'name' => 'required|string|max:255',
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => 'accepted',
        ]);

        $user = DB::transaction(function () use ($token, $data) {
            $invitation = Invitation::where('token_hash', hash('sha256', $token))->lockForUpdate()->first();
            if ($this->state($invitation) !== 'open') {
                return null;
            }
            // The email always comes from the invitation, never from the request.
            $user = User::create(['name' => $data['name'], 'email' => $invitation->email, 'password' => $data['password']]);
            $user->forceFill(['privacy_accepted_at' => now()])->save();
            $user->plan()->create(['capital' => $invitation->capital, 'agreement_signed_at' => $invitation->agreement_signed_at]);
            $invitation->update(['accepted_at' => now()]);

            return $user;
        });
        if (! $user) {
            return redirect("/portal/invitations/{$token}");
        }
        Auth::login($user);
        $r->session()->regenerate();

        return redirect('/portal/investments');
    }

    private function state(?Invitation $invitation): string
    {
        if (! $invitation) {
            return 'expired'; // unknown or replaced link: "no longer valid"
        }

        return $invitation->state() === 'open' && User::where('email', $invitation->email)->exists() ? 'used' : $invitation->state();
    }
}
