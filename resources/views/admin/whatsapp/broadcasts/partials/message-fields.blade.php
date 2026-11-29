<p class="help mb-3">
    <code class="rounded bg-slate-100 px-1 font-mono text-[11px]">{greeting}</code> becomes "Hi Sir" or "Hello Sir" and
    <code class="rounded bg-slate-100 px-1 font-mono text-[11px]">{regards}</code> "Regards" or "Thanks &amp; Regards", picked at random
    so no two messages are exactly the same. *word* is bold on WhatsApp.
</p>

<div class="mb-4">
    <label class="label" for="body_a">Message A — people we have talked to before</label>
    <textarea id="body_a" name="body_a" rows="16" class="input font-mono text-sm" required>{{ $a }}</textarea>
</div>

<div class="mb-4">
    <label class="label" for="body_b">Message B — people who wrote to us but never got a reply</label>
    <textarea id="body_b" name="body_b" rows="16" class="input font-mono text-sm" required>{{ $b }}</textarea>
</div>
