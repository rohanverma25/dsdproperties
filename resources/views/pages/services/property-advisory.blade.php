@extends('layouts.user-app')

@section('title', 'Property Advisor in Lucknow — Free 30-Minute Consultation | DSD')
@section('meta_description', 'Buying property in Lucknow? DSD Properties sells plots in IT City, Wellness City and Saumitra Vihar, and checks property papers before you pay.')
@section('meta_keywords', 'property advisor lucknow, property advisory lucknow, property consultant lucknow, buy plot lucknow, property verification lucknow')

@section('canonical', 'https://dsdproperties.in/services/property-advisory-lucknow')

{{-- Rewritten 26 Dec 2026: two services only (we sell plots, we check papers).
     Don't add back "unbiased / independent" claims, case studies or price tables without proof. --}}
@php
    $paWa = fn (string $msg) => 'https://wa.me/' . config('contact.wa') . '?text=' . rawurlencode($msg);
    $paBuyMsg = 'Hi, I want to buy a plot in Lucknow. Please share available plots and rates.';
    $paVerifyUrl = url('/services/property-verification-lucknow');

    $paPlots = [
        [
            'key' => 'it-city', 'name' => 'IT City', 'by' => 'LDA scheme', 'loc' => 'Sultanpur Road',
            'what' => 'Farmer-quota plots and land-pooling land',
            'img' => 'images/home/plot-it-city.webp',
            'guide' => '/blog/it-city-lucknow-lda-plots-guide-2026',
            'msg' => 'Hi, I want to buy a plot in IT City Lucknow. Please share available plots and rates.',
        ],
        [
            'key' => 'wellness', 'name' => 'Wellness City', 'by' => 'LDA scheme', 'loc' => 'Sultanpur Road',
            'what' => 'Farmer-quota plots and land-pooling land',
            'img' => 'images/home/plot-wellness-city.webp',
            'guide' => '/blog/wellness-city-lucknow-lda-plots-guide-2026',
            'msg' => 'Hi, I want to buy a plot in Wellness City Lucknow. Please share which plots are available.',
        ],
        [
            'key' => 'saumitra', 'name' => 'Saumitra Vihar', 'by' => 'Awas Vikas scheme', 'loc' => 'New Jail Road, Mohanlalganj',
            'what' => 'Farmer-quota plots',
            'img' => 'images/home/plot-saumitra-vihar.webp',
            'guide' => '/blog/saumitra-vihar-yojana-lucknow-2026',
            'msg' => 'Hi, I want to buy a plot in Saumitra Vihar. Please share available plot sizes and rates.',
        ],
    ];

    $paGuides = [
        ['/blog/plots-sultanpur-road-lucknow-2026', 'Plots on Sultanpur Road: prices zone by zone'],
        ['/blog/mohanlalganj-plot-lucknow-2026', 'Buying a plot in Mohanlalganj'],
        ['/blog/anant-nagar-yojana-lucknow-lda-2026', 'LDA Anant Nagar Yojana: plots, price and registration'],
        ['/blog/transforming-agricultural-land-residential-property-lucknow', 'Section 80: changing farm land to residential'],
        ['/blog/encumbrance-certificate-lucknow-how-to-apply-online', 'How to get an encumbrance certificate online'],
        ['/blog/dakhil-kharij-lucknow-mutation-process-guide', 'Dakhil kharij (mutation) after the registry'],
    ];

    // The visible FAQ and the FAQPage schema both read this list, so they always match.
    $paFaqs = [
        ['Is the consultation really free?',
         'Yes. The first conversation, up to 30 minutes, is free, and you do not have to buy anything after it. If you want us to check the papers of a property, that is a separate service with a fixed fee, starting at ₹5,000 for a residential plot or flat.'],
        ['Are you a broker or an advisor?',
         'We sell property and we check property papers. When a plot is one we are selling, we tell you so at the start. If you are buying from someone else, we can check the papers of that property for a fixed fee.'],
        ['Which plots do you sell in Lucknow?',
         'Right now we sell plots in three schemes: IT City and Wellness City on Sultanpur Road, which are LDA schemes, and Saumitra Vihar in Mohanlalganj, which is an Awas Vikas scheme. We are not part of LDA or Awas Vikas. Ask us on WhatsApp for the sizes and rates available today.'],
        ['What does property verification cost, and how long does it take?',
         'It costs ₹5,000 for a residential plot or flat, ₹7,000 for a commercial property, and ₹10,000 for the premium check. You get a PDF report, and most residential reports are ready in 48 hours.'],
        ['How do I check a builder before booking a flat?',
         'Open the UP RERA website and search for the project by its registration number. Check the promised completion date, the complaints and any orders against the builder. Then visit a project the same builder has already finished and speak to the people who live there.'],
        ['How much stamp duty will I pay in Lucknow?',
         'A man pays 7% stamp duty. A woman pays 6% on a property worth up to ₹1 crore, and 7% above that. The registration fee is another 1%. Duty is charged on the sale price or the circle rate value, whichever is higher.'],
        ['Can you help me fill the form for an LDA or Awas Vikas lottery?',
         'No, we do not fill lottery forms. You apply on the official website of LDA or Awas Vikas. Our scheme pages list the plots, prices, dates and official links, so please start there.'],
    ];

    $paSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Service',
                'name' => 'Property Advisory in Lucknow',
                'serviceType' => 'Property advisory',
                'url' => 'https://dsdproperties.in/services/property-advisory-lucknow',
                'description' => 'Help with buying a plot in Lucknow, and checking property papers before you pay. The first 30-minute conversation is free.',
                'areaServed' => ['@type' => 'City', 'name' => 'Lucknow'],
                'provider' => [
                    '@type' => 'RealEstateAgent',
                    'name' => 'DSD Properties',
                    'url' => 'https://dsdproperties.in',
                    'telephone' => config('contact.tel'),
                    'email' => config('contact.email'),
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => '128/LGE Sanjar Gold Complex, Near Kalindi Park, Vrindavan Sector 2',
                        'addressLocality' => 'Lucknow',
                        'addressRegion' => 'Uttar Pradesh',
                        'postalCode' => '226025',
                        'addressCountry' => 'IN',
                    ],
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f[0],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
                ], $paFaqs),
            ],
        ],
    ];
@endphp

@push('head')
<script type="application/ld+json">{!! json_encode($paSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<style>
.pa { font-family: 'Poppins', sans-serif; color: var(--text-secondary, #4b5563); font-size: 16px; line-height: 1.7; }
.pa *, .pa *::before, .pa *::after { box-sizing: border-box; }
.pa__in { max-width: 1080px; margin: 0 auto; padding: 0 20px; }
.pa__sec { padding: 56px 0; background: var(--bg-primary, #fff); }
.pa__sec--alt { background: var(--bg-secondary, #f3f4f6); }
.pa h2 { font-size: clamp(1.45rem, 3vw, 2rem); font-weight: 700; line-height: 1.25; color: var(--text-primary, #111827); margin: 0 0 10px; }
.pa h3 { font-size: 1.1rem; font-weight: 600; line-height: 1.35; color: var(--text-primary, #111827); margin: 0 0 6px; }
.pa p { margin: 0 0 14px; }
.pa__lead { max-width: 680px; margin-bottom: 28px !important; }
.pa__link { color: #007373; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
.dark .pa__link, [data-theme="dark"] .pa__link { color: #4fd1c5; }

.pa__btn { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: 12px 22px; border-radius: 10px; font-weight: 600; font-size: .95rem; line-height: 1.3; text-align: center; text-decoration: none; border: 1.5px solid transparent; }
.pa__btn--main { background: #c94700; color: #fff; }
.pa__btn--main:hover { background: #a93b00; color: #fff; }
.pa__btn--line { border-color: rgba(255,255,255,.6); color: #fff; }
.pa__btn--line:hover { background: rgba(255,255,255,.12); color: #fff; }
.pa__btn--teal { background: #007373; color: #fff; }
.pa__btn--teal:hover { background: #005c5c; color: #fff; }
.pa a:focus-visible, .pa summary:focus-visible { outline: 3px solid #ff8840; outline-offset: 3px; }

.pa__hero { background: #011f4b; color: rgba(255,255,255,.86); padding: 60px 0; }
.pa__hero h1 { font-size: clamp(1.85rem, 4.4vw, 2.9rem); font-weight: 700; line-height: 1.18; color: #fff; margin: 0 0 16px; max-width: 760px; }
.pa__hero p { max-width: 640px; font-size: 1.03rem; margin-bottom: 26px; }
.pa__hero .pa__small { font-size: .9rem; margin: 18px 0 0; color: rgba(255,255,255,.74); }
.pa__btns { display: flex; flex-wrap: wrap; gap: 12px; }

.pa__two { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
.pa__two ul { margin: 0 0 20px; padding-left: 20px; list-style: disc; }
.pa__two li { margin-bottom: 7px; }

.pa__plots { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.pa__plot { display: flex; flex-direction: column; background: var(--card-bg, #fff); border: 1px solid var(--border-color, #e5e7eb); border-radius: 12px; overflow: hidden; }
.pa__plot img { width: 100%; height: auto; aspect-ratio: 4/3; object-fit: cover; display: block; }
.pa__plotbody { padding: 18px; display: flex; flex-direction: column; flex: 1; font-size: .93rem; }
.pa__plotbody .pa__btn { margin-top: auto; width: 100%; }
.pa__plotbody .pa__guide { display: block; padding: 10px 0 0; text-align: center; }
.pa__note { font-size: .85rem; margin: 16px 0 0 !important; }

.pa__steps { list-style: none; margin: 0; padding: 0; max-width: 760px; counter-reset: pa; }
.pa__steps li { counter-increment: pa; position: relative; padding: 0 0 24px 50px; }
.pa__steps li:last-child { padding-bottom: 0; }
.pa__steps li::before { content: counter(pa); position: absolute; left: 0; top: -2px; width: 32px; height: 32px; border-radius: 50%; background: #011f4b; color: #fff; font-weight: 600; font-size: .9rem; display: flex; align-items: center; justify-content: center; }
.pa__steps p { margin: 0; }

.pa__docs { max-width: 800px; margin: 0; }
.pa__docs > div { display: grid; grid-template-columns: 240px 1fr; gap: 20px; padding: 14px 0; border-top: 1px solid var(--border-color, #e5e7eb); }
.pa__docs dt { font-weight: 600; color: var(--text-primary, #111827); }
.pa__docs dd { margin: 0; }

.pa__faq { max-width: 800px; }
.pa__faq details { border-top: 1px solid var(--border-color, #e5e7eb); }
.pa__faq details:last-child { border-bottom: 1px solid var(--border-color, #e5e7eb); }
.pa__faq summary { cursor: pointer; list-style: none; display: flex; justify-content: space-between; gap: 16px; padding: 16px 0; font-weight: 600; color: var(--text-primary, #111827); }
.pa__faq summary::-webkit-details-marker { display: none; }
.pa__faq summary::after { content: '+'; font-size: 1.35rem; line-height: 1.2; color: #007373; flex-shrink: 0; }
.pa__faq details[open] summary::after { content: '\2212'; }
.pa__faq p { padding-bottom: 6px; }

.pa__guides { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 4px 40px; }
.pa__guides a { display: block; padding: 10px 0; }
.pa__guides li, .pa__plotbody p, .pa__two li { text-align: left !important; }

@media (max-width: 860px) {
    .pa__plots { grid-template-columns: 1fr; max-width: 460px; margin: 0 auto; }
    .pa__two, .pa__guides { grid-template-columns: 1fr; }
}
@media (max-width: 600px) {
    .pa__sec { padding: 42px 0; }
    .pa__hero { padding: 42px 0; }
    .pa__btns .pa__btn { width: 100%; }
    .pa__docs > div { grid-template-columns: 1fr; gap: 2px; }
}
</style>

<div class="pa">

<section class="pa__hero">
    <div class="pa__in">
        <h1>Property advisor in Lucknow, for buying a plot or checking its papers</h1>
        <p>We do two things. We sell plots in Lucknow, and we check property papers before you pay. Tell us which one you need and we will take it from there.</p>
        <div class="pa__btns">
            <a href="{{ $paWa($paBuyMsg) }}" class="pa__btn pa__btn--main" target="_blank" rel="noopener" data-cta-kind="buy-plot-advisory">I want to buy a plot</a>
            <a href="{{ $paVerifyUrl }}" class="pa__btn pa__btn--line">I want papers checked</a>
        </div>
        <p class="pa__small">The first conversation, up to 30 minutes, is free.</p>
    </div>
</section>

<section class="pa__sec">
    <div class="pa__in">
        <h2>How we can help you</h2>
        <div class="pa__two" style="margin-top:24px">
            <div>
                <h3>You are looking for a plot</h3>
                <p>Tell us your budget, the size you want and whether you plan to build soon or hold the plot. We show you what we have that fits. If nothing fits, we say so.</p>
                <ul>
                    <li>Plots in IT City, Wellness City and Saumitra Vihar</li>
                    <li>Current sizes and rates on WhatsApp</li>
                    <li>Every property we sell goes through the same paper checks we do for other buyers</li>
                </ul>
                <a href="#plots" class="pa__link">See the plots we sell</a>
            </div>
            <div>
                <h3>You have already found a property</h3>
                <p>Send us its papers before you give token money. We check them against government records and give you a PDF report that says what is in order and what is not.</p>
                <ul>
                    <li>Ownership and land records</li>
                    <li>Loans or claims registered on the property</li>
                    <li>Court and revenue cases</li>
                    <li>LDA approval and Master Plan land use</li>
                </ul>
                <a href="{{ $paVerifyUrl }}" class="pa__link">See what the property check covers</a>
            </div>
        </div>
    </div>
</section>

<section class="pa__sec pa__sec--alt" id="plots">
    <div class="pa__in">
        <h2>Plots we are selling now</h2>
        <p class="pa__lead">Availability changes often, so ask for today's sizes and rates. Each guide has the scheme's map and details.</p>
        <div class="pa__plots">
            @foreach($paPlots as $p)
            <article class="pa__plot">
                <img src="{{ asset($p['img']) }}" alt="{{ $p['name'] }}, Lucknow" width="400" height="300" loading="lazy" decoding="async">
                <div class="pa__plotbody">
                    <h3>{{ $p['name'] }}</h3>
                    <p>{{ $p['by'] }}, {{ $p['loc'] }}.<br>{{ $p['what'] }}.</p>
                    <a class="pa__btn pa__btn--main" target="_blank" rel="noopener" data-cta-kind="buy-plot-{{ $p['key'] }}" href="{{ $paWa($p['msg']) }}">Ask for sizes and rates</a>
                    <a class="pa__link pa__guide" href="{{ url($p['guide']) }}">{{ $p['name'] }} map and guide</a>
                </div>
            </article>
            @endforeach
        </div>
        <p class="pa__note">We are a private business and are not part of LDA or Awas Vikas.</p>
    </div>
</section>

<section class="pa__sec">
    <div class="pa__in">
        <h2>What happens after you message us</h2>
        <p class="pa__lead">You can stop at any step.</p>
        <ol class="pa__steps">
            <li><h3>We talk</h3><p>You tell us your budget, the area you prefer and when you want to buy. This part is free.</p></li>
            <li><h3>We share what fits</h3><p>We send you the plots we have in your range, with size, location and rate. If you already have a property in mind, we tell you which papers we need to check it.</p></li>
            <li><h3>You see the plot and the papers</h3><p>Visit the plot, look at the documents and ask every question you have before any money changes hands.</p></li>
            <li><h3>Registry and mutation</h3><p>When you buy through us, we guide you through the registry, and then the dakhil kharij that puts the property in your name in the land records.</p></li>
        </ol>
    </div>
</section>

<section class="pa__sec pa__sec--alt">
    <div class="pa__in">
        <h2>Papers to ask for before you pay token money</h2>
        <p class="pa__lead">Ask every seller for these, including us. If a seller avoids the question, wait before you pay.</p>
        <dl class="pa__docs">
            <div><dt>Sale deed and earlier deeds</dt><dd>They show how the property reached the present seller. Look for a missing link.</dd></div>
            <div><dt>Latest khatauni</dt><dd>For land and plots. The seller's name and the gata number should match the deed.</dd></div>
            <div><dt>Encumbrance certificate</dt><dd>It shows loans and claims registered against the property.</dd></div>
            <div><dt>Section 80 order</dt><dd>Needed when farm land is being sold to you as a residential plot.</dd></div>
            <div><dt>Approved layout or RERA number</dt><dd>For a colony or a flat. Check the number yourself on the LDA or UP RERA website.</dd></div>
            <div><dt>Allotment and possession letters</dt><dd>For LDA and Awas Vikas property.</dd></div>
            <div><dt>Seller's identity proof</dt><dd>The name should be the same as in the sale deed.</dd></div>
        </dl>
        <p style="margin:26px 0 0"><a href="{{ $paVerifyUrl }}" class="pa__btn pa__btn--teal">Get these papers checked</a></p>
    </div>
</section>

<section class="pa__sec">
    <div class="pa__in">
        <h2>Asking about a government scheme?</h2>
        <p style="max-width:720px">If you want to apply for a new plot or flat directly from the government, start with our pages on <a class="pa__link" href="{{ url('/awas-vikas-schemes') }}">Awas Vikas schemes</a> and <a class="pa__link" href="{{ url('/lda-schemes') }}">LDA schemes</a>. For a question they don't answer, <a class="pa__link" href="{{ route('contact-us') }}">send us an enquiry</a>.</p>
    </div>
</section>

<section class="pa__sec pa__sec--alt">
    <div class="pa__in">
        <h2>Frequently asked questions</h2>
        <div class="pa__faq" style="margin-top:20px">
            @foreach($paFaqs as [$q, $a])
            <details @if($loop->first) open @endif>
                <summary>{{ $q }}</summary>
                <p>{{ $a }}</p>
            </details>
            @endforeach
        </div>
        <p style="margin:20px 0 0">To work out the exact amount for your property, use the <a class="pa__link" href="{{ url('/tools/stamp-duty-calculator-lucknow') }}">stamp duty calculator</a>.</p>
    </div>
</section>

@include('components.google-reviews', ['googleReviews' => $googleReviews ?? collect()])

<section class="pa__sec">
    <div class="pa__in">
        <h2>Guides to read before you buy</h2>
        <ul class="pa__guides" style="margin-top:14px">
            @foreach($paGuides as [$href, $text])
            <li><a class="pa__link" href="{{ url($href) }}">{{ $text }}</a></li>
            @endforeach
        </ul>
    </div>
</section>

<section class="pa__hero">
    <div class="pa__in">
        <h2 style="color:#fff">Tell us what you are looking for</h2>
        <p>Message us on WhatsApp at {{ config('contact.display') }}, or fill in the enquiry form and we will call you back.</p>
        <div class="pa__btns">
            <a href="{{ $paWa($paBuyMsg) }}" class="pa__btn pa__btn--main" target="_blank" rel="noopener" data-cta-kind="buy-plot-advisory">Ask about plots on WhatsApp</a>
            <a href="{{ route('contact-us') }}" class="pa__btn pa__btn--line">Fill in the enquiry form</a>
        </div>
    </div>
</section>

</div>
@endsection
