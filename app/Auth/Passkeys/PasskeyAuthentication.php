<?php

namespace App\Auth\Passkeys;

use Closure;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Support\WebAuthn;
use Throwable;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialRequestOptions;

/**
 * A passkey (device, phone or security key) as a second factor after the password. The user taps "Use passkey";
 * the browser signs a one-time challenge; the server checks it against the passkeys registered to that user.
 * Nothing here logs anyone in: Filament still completes the sign-in once the check passes.
 */
final class PasskeyAuthentication implements MultiFactorAuthenticationProvider
{
    public const SESSION_KEY = 'passkey.verification_options';

    public static function make(): static
    {
        return new self;
    }

    public function isEnabled(Authenticatable $user): bool
    {
        return $user instanceof PasskeyUser && $user->hasPasskeysEnabled();
    }

    public function getId(): string
    {
        return 'passkey';
    }

    public function getLoginFormLabel(): string
    {
        return 'Passkey (this device, a phone or a security key)';
    }

    /** @return array<Component> */
    public function getManagementSchemaComponents(): array
    {
        return [
            ViewField::make('passkey_manage')
                ->label('Passkeys')
                ->view('filament.passkeys.manage')
                ->viewData(fn (): array => [
                    'passkeys' => auth()->user() instanceof PasskeyUser ? auth()->user()->passkeys()->get() : collect(),
                ])
                ->dehydrated(false),
        ];
    }

    /** @return array<Component> */
    public function getChallengeFormComponents(Authenticatable $user): array
    {
        if (! $user instanceof PasskeyUser) {
            return [];
        }

        return [
            ViewField::make('passkey_prompt')
                ->view('filament.passkeys.challenge')
                ->viewData(fn (): array => ['options' => $this->challengeOptions($user)])
                ->dehydrated(false),
            Hidden::make('credential')
                ->required()
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    $this->verify($value, $user, $fail);
                }),
        ];
    }

    /** Creates a one-time challenge and remembers it in the session. Returns the options for the browser. */
    private function challengeOptions(PasskeyUser $user): string
    {
        $options = app(GenerateVerificationOptions::class)($user);
        session()->put(self::SESSION_KEY, WebAuthn::toJson($options));

        return (string) json_encode(WebAuthn::toBrowserArray($options), JSON_UNESCAPED_SLASHES);
    }

    /** The challenge is single use: pulling it from the session means a replayed answer finds nothing. */
    private function verify(mixed $value, PasskeyUser $user, Closure $fail): void
    {
        $serialized = session()->pull(self::SESSION_KEY);
        if (! is_string($value) || $value === '' || ! is_string($serialized)) {
            $fail('Your passkey check expired. Tap "Use passkey" again.');

            return;
        }

        try {
            $credential = WebAuthn::fromJson($value, PublicKeyCredential::class);
            $options = WebAuthn::fromJson($serialized, PublicKeyCredentialRequestOptions::class);
            app(VerifyPasskey::class)($credential, $options, $user);
        } catch (InvalidPasskeyException) {
            $fail('That passkey was not recognised for this account.');
        } catch (Throwable) {
            $fail('The passkey check did not complete. Try again.');
        }
    }
}
