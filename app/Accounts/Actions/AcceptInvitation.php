<?php

declare(strict_types=1);

namespace App\Accounts\Actions;

use App\Accounts\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\Audit;
use Illuminate\Support\Facades\DB;

/** Turns a valid invitation into an account. The link is single-use and the email is proven by receiving it. */
final class AcceptInvitation
{
    public function handle(string $token, string $name, string $password): User
    {
        return DB::transaction(function () use ($token, $name, $password): User {
            $invitation = Invitation::query()->where('token_hash', hash('sha256', $token))->lockForUpdate()->first();
            if ($invitation === null || ! $invitation->isUsable()) {
                throw new RuleViolation('invitation_invalid', 'This invitation is not valid. It may have been used or expired. Ask for a new one.', 404);
            }
            if (User::query()->where('email', $invitation->email)->exists()) {
                throw new RuleViolation('email_taken', 'An account with this email already exists. Sign in instead.', 422);
            }

            $user = User::create([
                'name' => mb_substr(trim($name), 0, 120), 'email' => $invitation->email, 'password' => $password,
                'role' => UserRole::Merchant, 'merchant_id' => $invitation->merchant_id,
            ]);
            // Set directly, not mass-assigned: receiving the invitation at this address is the email proof.
            $user->forceFill(['email_verified_at' => now()])->save();
            $invitation->update(['accepted_at' => now()]);
            Audit::record($user->id, 'invitation.accepted', 'invitation', $invitation->id, ['user' => $user->id]);

            return $user;
        });
    }
}
