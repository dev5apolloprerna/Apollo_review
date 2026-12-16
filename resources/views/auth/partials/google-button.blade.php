{{--
    "Continue with Google" using Google's popup (Google Identity Services code client).
    Google returns the one-time code to this page's JavaScript, which POSTs it to the server. No browser redirect to
    /auth/google/callback?iss=https://... is needed, so server firewalls (ModSecurity) cannot block the sign-in.

    @include('auth.partials.google-button', ['postUrl' => route('google.popup'), 'fallbackUrl' => route('google.login'), 'label' => 'Continue with Google'])
--}}
<button type="button" class="mr-google-btn" data-google-popup
        data-post="{{ $postUrl }}" data-fallback="{{ $fallbackUrl }}" data-label="{{ $label }}">
    <svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true">
        <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/>
        <path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
        <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
        <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/>
    </svg>
    <span data-google-label>{{ $label }}</span>
</button>
<p class="mr-google-error" data-google-error role="alert" hidden></p>

@once
<style>
    .mr-google-btn { display:flex; align-items:center; justify-content:center; gap:.75rem; width:100%; padding:.8rem 1rem;
        border:1px solid #dadce0; border-radius:.75rem; background:#fff; color:#1f1f1f; font-weight:600; cursor:pointer;
        transition:box-shadow .15s, background .15s; }
    .mr-google-btn:hover { background:#f8fafc; box-shadow:0 1px 3px rgba(60,64,67,.25); }
    .mr-google-btn:focus-visible { outline:2px solid #1a73e8; outline-offset:2px; }
    .mr-google-btn[disabled] { opacity:.7; cursor:wait; }
    .mr-google-error { margin:.6rem 0 0; font-size:.85rem; color:#b91c1c; text-align:center; }
</style>
<script src="https://accounts.google.com/gsi/client" async defer></script>
<script>
(function () {
    var CLIENT_ID = @json(config('services.google.client_id'));
    var SCOPES = @json(implode(' ', \App\Services\Google\GoogleOAuth::SCOPES));
    var CSRF = @json(csrf_token());

    function showError(btn, msg) {
        var el = btn.parentNode.querySelector('[data-google-error]');
        btn.disabled = false;
        btn.querySelector('[data-google-label]').textContent = btn.dataset.label;
        if (el) { el.textContent = msg; el.hidden = false; }
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-google-popup]');
        if (!btn) return;
        e.preventDefault();
        if (!CLIENT_ID) { showError(btn, 'Google sign-in is not configured yet.'); return; }
        if (!window.google || !google.accounts || !google.accounts.oauth2) {
            location.href = btn.dataset.fallback; // Google script blocked: use the normal redirect sign-in
            return;
        }
        var client = google.accounts.oauth2.initCodeClient({
            client_id: CLIENT_ID,
            scope: SCOPES,
            ux_mode: 'popup',
            select_account: true,
            include_granted_scopes: true,
            callback: function (resp) {
                if (resp.error || !resp.code) {
                    showError(btn, resp.error === 'access_denied' ? 'Google sign-in was cancelled.' : 'Google sign-in failed. Please try again.');
                    return;
                }
                btn.disabled = true;
                btn.querySelector('[data-google-label]').textContent = 'Signing in…';
                fetch(btn.dataset.post, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF
                    },
                    body: JSON.stringify({ code: resp.code })
                }).then(function (r) {
                    return r.json().catch(function () { return {}; }).then(function (d) { return { status: r.status, d: d }; });
                }).then(function (res) {
                    if (res.d.redirect) { location.href = res.d.redirect; return; }
                    if (res.status === 419) { showError(btn, 'Your page expired. Please refresh the page and try again.'); return; }
                    showError(btn, res.d.message || 'Google sign-in failed (error ' + res.status + '). Please try again.');
                }).catch(function () {
                    showError(btn, 'Could not reach the server. Please check your connection and try again.');
                });
            },
            error_callback: function (err) {
                if (err && err.type === 'popup_closed') return;
                showError(btn, 'The Google window could not open. Please allow pop-ups for this site and try again.');
            }
        });
        client.requestCode();
    });
})();
</script>
@endonce
