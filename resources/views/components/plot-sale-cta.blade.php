{{--
    Plot sales + verification CTA (30 Oct 2026 focus: Saumitra Vihar, IT City, Wellness City, ₹5,000 verification).
    The three plot cards open WhatsApp directly (hot leads); verification goes to its service page.
    Restyled 29 Dec 2026 to match the home page "Plots we are selling now" cards: white card, teal label,
    navy name, green WhatsApp button.
    GA4 counts the wa.me clicks as whatsapp_click / generate_lead via partials/ga4.
    Usage: @include('components.plot-sale-cta', ['focus' => 'it-city', 'from' => 'news-story'])
           focus:  saumitra | it-city | wellness | null — that scheme's card is shown first.
           verify: false hides the verification strip (the /news sidebar has its own box).
           plain:  true draws the boxed version with a coloured edge (the /news list and lottery result pages).
--}}
@php
    $wa = config('contact.wa');
    $from = $from ?? 'news';
    $verify = $verify ?? true;
    $plain = $plain ?? false;
    $schemes = [
        'saumitra' => [
            'name'  => 'Saumitra Vihar',
            'badge' => 'Awas Vikas · RERA approved',
            'line'  => 'Farmer-quota plots',
            'btn'   => 'Get plot details',
            'msg'   => 'Hi, I want to buy a plot in Saumitra Vihar. Please share available plot sizes and rates.',
        ],
        'it-city' => [
            'name'  => 'IT City',
            'badge' => 'LDA scheme',
            'line'  => 'Farmer-quota plots and land-pooling land',
            'btn'   => 'Ask rates & sizes',
            'msg'   => 'Hi, I want to buy a plot in IT City Lucknow. Please share available plots and rates.',
        ],
        'wellness' => [
            'name'  => 'Wellness City',
            'badge' => 'LDA scheme',
            'line'  => 'Farmer-quota plots and land-pooling land',
            'btn'   => 'Check availability',
            'msg'   => 'Hi, I want to buy a plot in Wellness City Lucknow. Please share which plots are available.',
        ],
    ];
    $focus = $focus ?? null;
    if ($focus && isset($schemes[$focus])) {
        $schemes = [$focus => $schemes[$focus]] + $schemes;
    }
@endphp
<div class="psc{{ $plain ? ' psc--plain' : '' }}">
    <div class="psc__head">
        <p class="psc__kicker">Buy a Plot</p>
        <p class="psc__title">Looking to buy a plot?</p>
        <p class="psc__text">Pick a scheme and chat with us directly on WhatsApp.</p>
    </div>
    <div class="psc__list">
        @foreach($schemes as $key => $s)
            <a class="psc__card psc__card--{{ $key }}{{ $key === $focus ? ' psc__card--focus' : '' }}" target="_blank" rel="noopener" data-cta-kind="buy-plot-{{ $key }}"
               href="https://wa.me/{{ $wa }}?text={{ rawurlencode($s['msg'].' (from dsdproperties.in '.$from.')') }}">
                <span class="psc__tags">
                    <span class="psc__badge">{{ $s['badge'] }}</span>
                    @if($key === $focus)<span class="psc__ribbon">In this story</span>@endif
                </span>
                <span class="psc__name">{{ $s['name'] }}</span>
                <span class="psc__line">{{ $s['line'] }}</span>
                <span class="psc__btn">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.08-.3-.15-1.26-.46-2.39-1.48-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.07c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2-1.41.25-.7.25-1.29.18-1.41-.08-.13-.28-.2-.57-.35zM12.05 21.8h-.01a9.87 9.87 0 01-5.03-1.38l-.36-.22-3.74.99 1-3.65-.24-.37a9.86 9.86 0 01-1.51-5.26c0-5.45 4.44-9.88 9.89-9.88 2.64 0 5.12 1.03 6.99 2.9a9.83 9.83 0 012.89 6.99c0 5.45-4.44 9.88-9.88 9.88zm8.41-18.3A11.82 11.82 0 0012.05 0C5.5 0 .16 5.34.16 11.89c0 2.1.55 4.14 1.59 5.95L.06 24l6.3-1.65a11.88 11.88 0 005.68 1.45h.01c6.55 0 11.89-5.34 11.89-11.9 0-3.18-1.24-6.17-3.48-8.41z"/></svg>
                    {{ $s['btn'] }}
                    <span class="psc__arrow" aria-hidden="true">→</span>
                </span>
            </a>
        @endforeach
    </div>
    @if($verify)
    <a class="psc__verify" href="{{ url('/services/property-verification-lucknow') }}" data-cta-kind="verify">
        <span class="psc__vicon" aria-hidden="true">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M12 3l7 3v6c0 4.2-3 7.7-7 9-4-1.3-7-4.8-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>
        </span>
        <span class="psc__vtext">Buying elsewhere? Full check before you buy for <strong>₹5,000</strong></span>
        <span class="psc__vgo" aria-hidden="true">→</span>
    </a>
    @endif
    <p class="psc__note">Independent resale service; not affiliated with LDA or Awas Vikas.</p>
</div>

@once
<style>
    .psc { font-family:'Plus Jakarta Sans',sans-serif; border-top:1px solid #e5e7eb; padding-top:26px; }
    .psc__head { margin-bottom:16px; }
    .psc__kicker { display:flex; align-items:center; gap:8px; font-size:.7rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:#008080; margin:0 0 8px; }
    .psc__kicker::before { content:''; width:18px; height:2px; background:#008080; }
    .psc__title { font-size:1.35rem; font-weight:700; color:#0b1a33; line-height:1.3; margin:0 0 4px; }
    .psc__text { font-size:.95rem; line-height:1.5; color:#64748b; margin:0; }

    .psc__list { display:grid; grid-template-columns:1fr; gap:14px; }
    @media(min-width:720px){ .psc__list { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    .psc__card { display:flex; flex-direction:column; padding:18px; border-radius:16px; background:#fff; border:1px solid #e2e8f0;
                 color:#0b1a33 !important; text-decoration:none !important; transition:border-color .15s, box-shadow .15s; }
    .psc__card:hover { border-color:#008080; box-shadow:0 8px 20px -14px rgba(1,31,75,.4); }
    .psc__card--focus { border-color:#008080; }
    .psc__tags { display:flex; flex-wrap:wrap; align-items:center; gap:6px 10px; margin-bottom:6px; }
    .psc__badge { font-size:.68rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#008080; }
    .psc__ribbon { font-size:.68rem; font-weight:600; color:#c2410c; background:#fff4ec; border-radius:999px; padding:2px 9px; }
    .psc__name { font-size:1.15rem; font-weight:700; line-height:1.3; }
    .psc__line { font-size:.88rem; line-height:1.5; color:#64748b; margin:4px 0 16px; }
    .psc__btn { display:flex; align-items:center; justify-content:center; gap:8px; margin-top:auto; background:#25D366; color:#fff; border-radius:999px;
                padding:10px 14px; font-size:.88rem; font-weight:700; transition:background .15s; }
    .psc__card:hover .psc__btn { background:#1ebe5a; }
    .psc__btn svg { flex-shrink:0; }
    .psc__arrow { display:none; }

    .psc__verify { display:flex; align-items:center; gap:12px; margin-top:14px; padding:14px 18px; border-radius:16px;
                   background:#f5f7f9; border:1px solid #e2e8f0; color:#0b1a33 !important; text-decoration:none !important; transition:border-color .15s; }
    .psc__verify:hover { border-color:#008080; }
    .psc__vicon { display:flex; align-items:center; justify-content:center; width:34px; height:34px; border-radius:10px; background:#e0f0f0; color:#008080; flex-shrink:0; }
    .psc__vtext { font-size:.92rem; line-height:1.45; }
    .psc__vtext strong { color:#FF5C00; }
    .psc__vgo { margin-left:auto; font-weight:700; color:#008080; }
    .psc__note { font-size:.75rem; color:#94a3b8; margin:12px 0 0; }

    /* Plain variant: white cards, a thin coloured edge, green WhatsApp button text */
    .psc--plain { background:#fff; border:1px solid #e5e7eb; border-radius:18px; padding:20px; }
    .psc--plain .psc__head { margin-bottom:14px; }
    .psc--plain .psc__kicker { display:inline-block; font-size:.64rem; font-weight:800; letter-spacing:.14em; color:#64748b; }
    .psc--plain .psc__kicker::before { display:none; }
    .psc--plain .psc__title { font-size:1.2rem; color:#0b1e5b; margin-bottom:2px; }
    .psc--plain .psc__text { font-size:.9rem; color:#6b7280; }
    .psc--plain .psc__list { grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:10px; }
    .psc--plain .psc__card { gap:2px; border-radius:14px; color:#0f172a !important; border:1px solid #e5e7eb; border-left:4px solid var(--psc-c); padding:12px 14px; }
    .psc--plain .psc__card:hover { box-shadow:none; border-color:var(--psc-c); }
    .psc--plain .psc__card--saumitra { --psc-c:#6d28d9; }
    .psc--plain .psc__card--it-city  { --psc-c:#0369a1; }
    .psc--plain .psc__card--wellness { --psc-c:#047857; }
    .psc--plain .psc__badge { font-size:.7rem; font-weight:600; letter-spacing:0; text-transform:none; color:#64748b; }
    .psc--plain .psc__name { font-size:1.05rem; }
    .psc--plain .psc__line { font-size:.86rem; line-height:1.45; margin:0 0 8px; }
    .psc--plain .psc__btn, .psc--plain .psc__card:hover .psc__btn { justify-content:flex-start; background:none; border-radius:0; padding:0; color:#128C7E; }
    .psc--plain .psc__btn svg { color:#25D366; }
    .psc--plain .psc__arrow { display:inline; margin-left:auto; }
    .psc--plain .psc__verify { gap:10px; margin-top:12px; padding:11px 14px; border-radius:12px; background:#fff; border-color:#e5e7eb; color:#0f172a !important; }
    .psc--plain .psc__verify:hover { border-color:#FF5C00; }
    .psc--plain .psc__vicon { width:32px; height:32px; border-radius:9px; background:#FF5C00; color:#fff; }
    .psc--plain .psc__vtext { font-size:.86rem; }
    .psc--plain .psc__vtext strong { color:#c2410c; }
    .psc--plain .psc__vgo { color:#FF5C00; }
</style>
@endonce
