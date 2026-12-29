<?php

declare(strict_types=1);

namespace App\Http\Controllers\Invite;

use App\Accounts\Actions\AcceptInvitation;
use App\Models\Invitation;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

final class InviteController
{
    public function show(string $token): View
    {
        $invitation = $this->find($token);

        return view('invite.accept', [
            'token' => $token,
            'valid' => $invitation !== null,
            'merchant' => $invitation?->merchant?->name,
            'email' => $invitation?->email,
        ]);
    }

    public function accept(Request $request, string $token, AcceptInvitation $accept): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except('password', 'password_confirmation'));
        }
        try {
            $user = $accept->handle($token, (string) $request->input('name'), (string) $request->input('password'));
        } catch (RuleViolation $e) {
            return back()->withErrors(['invite' => $e->getMessage()])->withInput($request->except('password', 'password_confirmation'));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/admin');
    }

    private function find(string $token): ?Invitation
    {
        $invitation = Invitation::query()->where('token_hash', hash('sha256', $token))->first();

        return $invitation !== null && $invitation->isUsable() ? $invitation : null;
    }
}
