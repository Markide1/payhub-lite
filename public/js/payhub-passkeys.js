/*
 * Passkey helper for Payhub. Talks to the routes of laravel/passkeys and to the Filament two-factor challenge.
 * Not run by automated tests: it needs a real browser and an authenticator to check.
 */
(function () {
    const b64uToBuf = (s) => {
        s = s.replace(/-/g, '+').replace(/_/g, '/');
        while (s.length % 4) s += '=';
        const bin = atob(s);
        const bytes = new Uint8Array(bin.length);
        for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
        return bytes.buffer;
    };
    const bufToB64u = (buf) => {
        let bin = '';
        for (const b of new Uint8Array(buf)) bin += String.fromCharCode(b);
        return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    };
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const decodeOptions = (pk) => {
        const o = { ...pk };
        if (pk.challenge) o.challenge = b64uToBuf(pk.challenge);
        if (pk.user) o.user = { ...pk.user, id: b64uToBuf(pk.user.id) };
        for (const list of ['allowCredentials', 'excludeCredentials']) {
            if (pk[list]) o[list] = pk[list].map((c) => ({ ...c, id: b64uToBuf(c.id) }));
        }
        return o;
    };

    const encodeCredential = (cred) => {
        const r = cred.response;
        const response = { clientDataJSON: bufToB64u(r.clientDataJSON) };
        if (r.attestationObject) response.attestationObject = bufToB64u(r.attestationObject);
        if (r.authenticatorData) response.authenticatorData = bufToB64u(r.authenticatorData);
        if (r.signature) response.signature = bufToB64u(r.signature);
        if (r.userHandle) response.userHandle = bufToB64u(r.userHandle);
        if (r.getTransports) response.transports = r.getTransports();
        return {
            id: cred.id,
            rawId: bufToB64u(cred.rawId),
            type: cred.type,
            response,
            clientExtensionResults: cred.getClientExtensionResults ? cred.getClientExtensionResults() : {},
            authenticatorAttachment: cred.authenticatorAttachment ?? null,
        };
    };

    const json = async (response) => {
        const body = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(body.message || 'Something went wrong. Please try again.');
        return body;
    };

    async function registerPasskey(name) {
        const options = await json(await fetch('/user/passkeys/options', { headers: { Accept: 'application/json' }, credentials: 'same-origin' }));
        const cred = await navigator.credentials.create({ publicKey: decodeOptions(options.options ?? options) });
        return json(await fetch('/user/passkeys', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: JSON.stringify({ name, credential: encodeCredential(cred) }),
        }));
    }

    async function deletePasskey(id) {
        return json(await fetch(`/user/passkeys/${id}`, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        }));
    }

    async function answerChallenge(button) {
        const options = JSON.parse(button.dataset.options);
        const cred = await navigator.credentials.get({ publicKey: decodeOptions(options) });
        const input = document.querySelector('input[name="data.credential"], [wire\\:model="data.credential"]');
        if (!input) throw new Error('The sign-in form was not found. Reload the page and try again.');
        input.value = JSON.stringify(encodeCredential(cred));
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        button.closest('form')?.requestSubmit();
    }

    // Browsers only offer passkeys on localhost or https. Say so instead of failing with a vague message.
    const passkeysAllowed = () => window.isSecureContext && !!window.PublicKeyCredential;
    const showInsecureNotice = () => {
        if (passkeysAllowed()) return;
        document.querySelectorAll('[data-passkey-insecure]').forEach((el) => el.classList.remove('hidden'));
        document.querySelectorAll('[data-passkey-register]').forEach((el) => (el.disabled = true));
    };
    document.addEventListener('DOMContentLoaded', showInsecureNotice);

    const status = (text) => {
        const el = document.querySelector('[data-passkey-status]');
        if (el) el.textContent = text;
    };

    document.addEventListener('click', async (event) => {
        const register = event.target.closest('[data-passkey-register]');
        const remove = event.target.closest('[data-passkey-delete]');
        const challenge = event.target.closest('[data-passkey-challenge]');
        try {
            if (register) {
                if (!passkeysAllowed()) throw new Error('Passkeys need http://localhost:8000 or https. Open the app at that address.');
                const name = document.querySelector('[data-passkey-name]')?.value || 'Passkey';
                status('Waiting for your device…');
                await registerPasskey(name);
                location.reload();
            } else if (remove) {
                if (!confirm('Remove this passkey? You can add it again later.')) return;
                await deletePasskey(remove.dataset.passkeyDelete);
                location.reload();
            } else if (challenge) {
                event.preventDefault();
                if (!passkeysAllowed()) throw new Error('Passkeys need http://localhost:8000 or https. Open the app at that address.');
                await answerChallenge(challenge);
            }
        } catch (error) {
            if (register || remove) status(error.message);
            else alert(error.message);
        }
    });
})();
