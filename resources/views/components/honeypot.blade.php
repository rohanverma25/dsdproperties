{{--
    Spam trap. A real person never sees or fills this, so any request that
    arrives with it non-empty is a bot.

    Positioned off-screen rather than display:none — some bots skip fields that
    are outright hidden, but fill anything still in the layout. aria-hidden and
    tabindex="-1" keep it away from screen readers and keyboard tabbing.

    The name has to look plausible or bots ignore it, which means password
    managers might try to fill it too — hence the opt-out attributes below.
    A drop is logged (see ChecksHoneypot) so a bad autofill cannot silently
    swallow real enquiries.
--}}
<div style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
    <label for="website_url_{{ $formId ?? 'f' }}">Leave this field empty</label>
    <input type="text" id="website_url_{{ $formId ?? 'f' }}" name="website_url"
           tabindex="-1" value=""
           autocomplete="off"
           data-lpignore="true"
           data-1p-ignore
           data-bwignore
           data-form-type="other">
</div>
{{-- Cloudflare Turnstile (only when TURNSTILE_SITE_KEY is set). "interaction-only" keeps it invisible
     unless Cloudflare needs the visitor to tick a box. It puts a hidden cf-turnstile-response input
     inside this form; ChecksHoneypot verifies it on the server. --}}
@if(config('services.turnstile.site_key'))
@php $tsId = 'ts' . substr(md5(uniqid('', true)), 0, 10); @endphp
{{-- data-retry="never": Turnstile's own retry ran every ~8 s forever on a failed widget, so one open
     desktop tab sent 100+ turnstile_error events. Retries are now done by dsdTurnstileError below. --}}
<div class="cf-turnstile" id="{{ $tsId }}" data-sitekey="{{ config('services.turnstile.site_key') }}"
     data-appearance="interaction-only" data-size="flexible" data-theme="light"
     data-retry="never"
     data-action="{{ $formId ?? 'form' }}"
     data-error-callback="{{ $tsId }}_err" data-callback="{{ $tsId }}_ok" style="margin:6px 0;"></div>
<script>
window['{{ $tsId }}_err'] = function (code) { return window.dsdTurnstileError ? window.dsdTurnstileError(code, '{{ $tsId }}') : true; };
window['{{ $tsId }}_ok'] = function () { if (window.dsdTurnstileOk) window.dsdTurnstileOk('{{ $tsId }}'); };
</script>
@once
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<script>
// Without an error callback Turnstile throws uncaught errors (codes 300xxx/600xxx), which showed up as
// JS "exception" events. Handle them here (returning true = handled).
// Retry rule: up to 3 quick retries (5 s, 10 s, 20 s). After that the widget waits until the visitor
// touches its form, then tries once more, so a real person can still submit but an idle tab stays quiet.
// GA4 gets one turnstile_error per widget per error code (plus "gave_up" once), not one per retry.
(function () {
    var state = {};
    function s(id) { return state[id] || (state[id] = { fails: 0, sent: {}, waiting: false }); }
    function reset(id) { try { var el = document.getElementById(id); if (window.turnstile && el) window.turnstile.reset(el); } catch (e) {} }
    function ga(id, code) {
        var st = s(id); if (st.sent[code]) return; st.sent[code] = 1;
        try { if (window.gtag) gtag('event', 'turnstile_error', { error_code: String(code || '').slice(0, 20) }); } catch (e) {}
    }
    window.dsdTurnstileError = function (code, id) {
        if (!id) return true;
        var st = s(id); st.fails++;
        ga(id, code);
        if (st.fails <= 3) {
            setTimeout(function () { reset(id); }, 5000 * Math.pow(2, st.fails - 1));
        } else if (!st.waiting) {
            ga(id, 'gave_up');
            st.waiting = true;
            var el = document.getElementById(id), form = el && el.closest ? el.closest('form') : null;
            if (form) {
                var again = function () {
                    form.removeEventListener('focusin', again, true);
                    st.waiting = false; st.fails = 2; // one more try, then wait again
                    reset(id);
                };
                form.addEventListener('focusin', again, true);
            }
        }
        return true;
    };
    window.dsdTurnstileOk = function (id) { var st = s(id); st.fails = 0; st.waiting = false; };
})();
// A Turnstile token works once. After any form on the page is submitted, give its widget a fresh
// token so a retry (e.g. after fixing a phone number) isn't silently dropped by the server.
document.addEventListener('submit', function (e) {
    var w = e.target && e.target.querySelector ? e.target.querySelector('.cf-turnstile') : null;
    if (!w) return;
    setTimeout(function () { try { if (window.turnstile) window.turnstile.reset(w); } catch (err) {} }, 1500);
}, true);
</script>
@endonce
@endif
