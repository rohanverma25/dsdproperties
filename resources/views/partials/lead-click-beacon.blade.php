{{--
    Lead clicks for our own reports — included from partials/ga4 (every public layout).
    A click on a WhatsApp, phone (tel:) or email (mailto:) link is sent to POST /t/lc with
    sendBeacon, so it is stored even though the page is leaving. LeadClickController ties it
    to the visitor + visit, and /users "Marketing sources" counts it per source / campaign.
    Only the number / address and the button text are sent, never the WhatsApp message.
--}}
<script>
(function () {
  'use strict';
  var URL_ = '/t/lc';
  var WA = /(^|\/\/)(wa\.me|api\.whatsapp\.com|web\.whatsapp\.com)|^whatsapp:\/\//i;
  document.addEventListener('click', function (e) {
    try {
      var a = e.target && e.target.closest && e.target.closest('a[href]');
      if (!a) return;
      var raw = a.getAttribute('href') || '', abs = a.href || raw, t = null;
      if (WA.test(abs) || WA.test(raw)) t = 'whatsapp';
      else if (/^tel:/i.test(raw)) t = 'phone';
      else if (/^mailto:/i.test(raw)) t = 'email';
      if (!t || !navigator.sendBeacon) return;
      var href = t === 'whatsapp' ? abs.split('?')[0] + (/[?&]phone=/.test(abs) ? '?phone=' + ((abs.match(/[?&]phone=([^&]*)/) || [])[1] || '') : '') : raw;
      var label = (a.innerText || a.textContent || a.getAttribute('aria-label') || a.getAttribute('title') || '').replace(/\s+/g, ' ').trim().slice(0, 120);
      var fd = new FormData();
      fd.append('t', t);
      fd.append('h', href.slice(0, 300));
      fd.append('l', label);
      fd.append('p', location.pathname + location.search);
      navigator.sendBeacon(URL_, fd);
    } catch (x) {}
  }, true);
})();
</script>
