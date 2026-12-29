<?php

declare(strict_types=1);

namespace App\Accounts\Actions;

use App\Accounts\Notifications\MerchantInvitation;
use App\Models\Invitation;
use App\Models\Merchant;
use App\Models\User;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/** Emails a link that lets one person create their account for one merchant. Old open invitations for the address stop working. */
final class InviteMerchantUser
{
    public const HOURS = 72;

    public function handle(Merchant $merchant, string $email, ?int $invitedBy): Invitation
    {
        $email = mb_strtolower(trim($email));
        if (User::query()->where('email', $email)->exists()) {
            throw new RuleViolation('email_taken', 'An account with this email already exists.', 422);
        }

        $token = Str::random(64);
        $invitation = DB::transaction(function () use ($merchant, $email, $invitedBy, $token): Invitation {
            Invitation::query()->where('merchant_id', $merchant->id)->where('email', $email)
                ->whereNull('accepted_at')->update(['expires_at' => now()]);

            return Invitation::create([
                'merchant_id' => $merchant->id, 'email' => $email, 'role' => 'merchant',
                'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHours(self::HOURS), 'invited_by' => $invitedBy,
            ]);
        });

        Notification::route('mail', $email)->notify(new MerchantInvitation(
            $merchant->name, route('invitations.show', ['token' => $token]), self::HOURS,
        ));
        Audit::record($invitedBy, 'invitation.sent', 'invitation', $invitation->id, ['merchant' => $merchant->public_id]);

        return $invitation;
    }
}
