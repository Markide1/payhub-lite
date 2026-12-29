<?php

declare(strict_types=1);

namespace App\Accounts\Actions;

use App\Models\Invitation;
use App\Models\User;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a person's account and their personal data: name, email, password, two-factor secrets, sign-in sessions and
 * tokens. Kept on purpose: payment, statement and audit records. Those belong to the merchant and must be kept for
 * tax and audit (see docs/09). The merchant itself is never deleted here.
 */
final class DeleteAccount
{
    public function handle(User $user): void
    {
        if ($user->isOperator() && User::query()->where('role', 'operator')->count() === 1) {
            throw new RuleViolation('last_operator', 'You are the only operator. Add another operator before deleting this account.', 422);
        }

        DB::transaction(function () use ($user): void {
            Audit::record($user->id, 'account.deleted', 'user', $user->id, [
                'role' => $user->role->value,
                'merchant' => $user->merchant?->public_id,
            ]);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('personal_access_tokens')->where('tokenable_type', User::class)->where('tokenable_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            Invitation::query()->where('invited_by', $user->id)->update(['invited_by' => null]);
            $user->delete();
        });
    }
}
