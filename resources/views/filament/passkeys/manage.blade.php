<div class="space-y-4" data-passkey-manage>
    <h3 class="text-base font-semibold">Passkeys</h3>
    <p class="text-sm opacity-80">Sign in with your fingerprint, face or screen lock on a device you trust.</p>
    <p class="rounded-md border border-amber-500/40 bg-amber-500/10 p-3 text-sm hidden" data-passkey-insecure>
        Passkeys only work when this page is opened as <strong>http://localhost:8000</strong> (or over https). Open that address instead of 127.0.0.1.
    </p>
    @forelse ($passkeys as $passkey)
        <div class="flex items-center justify-between gap-4 rounded-lg border p-3">
            <div>
                <div class="font-medium">{{ $passkey->name }}</div>
                <div class="text-xs opacity-70">
                    Added {{ $passkey->created_at?->format('j M Y') }}
                    @if ($passkey->last_used_at) · last used {{ $passkey->last_used_at->diffForHumans() }} @endif
                </div>
            </div>
            <button type="button" class="fi-btn fi-color-danger" data-passkey-delete="{{ $passkey->getKey() }}">Remove</button>
        </div>
    @empty
        <p class="text-sm opacity-70">No passkeys yet. Add one below so you can sign in with it.</p>
    @endforelse

    <div class="flex flex-wrap items-end gap-2">
        <label class="grow">
            <span class="text-sm">Name this passkey</span>
            <input type="text" maxlength="255" value="This device" class="fi-input w-full" data-passkey-name>
        </label>
        <button type="button" class="fi-btn fi-color-primary" data-passkey-register>Add passkey</button>
    </div>
    <p class="text-xs opacity-70" data-passkey-status role="status"></p>
</div>
