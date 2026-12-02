@extends('layouts.user-app')

@section('title', 'About DSD Properties — Transparent Real Estate Platform in Lucknow')
@section('meta_description', 'Founded in 2025 by Dheer Singh, DSD Properties sells plots and flats in Lucknow from authorised sellers and verifies property papers before you buy. Meet our team and read how we started.')
@section('meta_keywords', 'DSD Properties founder, Dheer Singh real estate, Lucknow property consultant, transparent real estate Lucknow, property fraud prevention, LDA approval check, property verification Lucknow')

@push('head')
{{-- noindex while the page is being reworked (user, 2 Dec 2026). Remove this line + re-add /about to the static sitemap in routes/web.php when done. --}}
<meta name="robots" content="noindex, nofollow">
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "LocalBusiness",
  "name": "DSD Properties",
  "image": "{{ asset('images/logo.webp') }}",
  "@id": "{{ url('/') }}",
  "url": "{{ url('/') }}",
  "telephone": "+91-{{ config('contact.dashed') }}",
  "email": "dheer.singh@dsdproperties.in",
  "address": {
    "@type": "PostalAddress",
    "streetAddress": "128/LGE Sanjar Gold Complex, Near Kalindi Park, Vrindavan Sector 2",
    "addressLocality": "Lucknow",
    "postalCode": "226025",
    "addressRegion": "Uttar Pradesh",
    "addressCountry": "IN"
  },
  "geo": { "@type": "GeoCoordinates", "latitude": 26.8467, "longitude": 80.9462 },
  "openingHoursSpecification": {
    "@type": "OpeningHoursSpecification",
    "dayOfWeek": ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"],
    "opens": "09:00", "closes": "18:00"
  },
  "sameAs": ["https://www.linkedin.com/in/dheer-singh-416370137/"],
  "founder": {
    "@type": "Person",
    "name": "Dheer Singh",
    "jobTitle": "Founder & CEO",
    "alumniOf": "APJ Abdul Kalam Technological University",
    "knowsAbout": ["Real Estate", "Property Valuation", "Software Development", "Data Analysis"],
    "url": "https://www.linkedin.com/in/dheer-singh-416370137/"
  },
  "areaServed": { "@type": "City", "name": "Lucknow", "sameAs": "https://en.wikipedia.org/wiki/Lucknow" },
  "priceRange": "₹5000",
  "paymentAccepted": ["Cash", "UPI", "Bank Transfer"],
  "currenciesAccepted": "INR"
}
</script>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Person",
  "name": "Dheer Singh",
  "jobTitle": "Founder & CEO at DSD Properties",
  "worksFor": { "@type": "Organization", "name": "DSD Properties" },
  "alumniOf": { "@type": "CollegeOrUniversity", "name": "APJ Abdul Kalam Technological University" },
  "knowsAbout": ["Real Estate in Lucknow", "Property Valuation", "RERA Compliance", "LDA Schemes", "Property Documentation"],
  "address": { "@type": "PostalAddress", "addressLocality": "Lucknow", "addressRegion": "Uttar Pradesh", "addressCountry": "IN" },
  "sameAs": "https://www.linkedin.com/in/dheer-singh-416370137/"
}
</script>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    { "@type": "ListItem", "position": 1, "name": "Home",  "item": "{{ url('/') }}" },
    { "@type": "ListItem", "position": 2, "name": "About", "item": "{{ url('/about') }}" }
  ]
}
</script>
@endpush

@section('content')
<style>
:root {
    --ab-navy:#011f4b; --ab-teal:#008080; --ab-orange:#FF5C00;
    --ab-t1:var(--text-primary,#111827); --ab-t2:var(--text-secondary,#4b5563); --ab-t3:var(--text-tertiary,#9ca3af);
    --ab-card:var(--card-bg,#fff); --ab-border:var(--border-color,#e5e7eb);
    --ab-bg:var(--bg-primary,#fff); --ab-bg2:var(--bg-secondary,#f3f4f6);
    --ab-teal-bg:var(--color-light-teal,#e0f2f1);
}
.ab { font-family:'Poppins',sans-serif; overflow-x:hidden; }
.ab-c { max-width:1100px; margin:0 auto; padding:0 24px; }

/* reveal */
@keyframes ab-up { from{opacity:0;transform:translateY(28px)} to{opacity:1;transform:none} }
.ab-rv { opacity:0; transform:translateY(22px); transition:opacity .6s ease, transform .6s ease; transition-delay:var(--rd,0s); }
.ab-rv.visible { opacity:1; transform:none; }

/* ── HERO ── */
.ab-hero {
    position:relative; overflow:hidden;
    background:linear-gradient(135deg,#011f4b 0%,#013870 45%,#005f6b 100%);
    padding:96px 0 0;
}
.ab-hero__grid {
    position:absolute; inset:0;
    background-image:linear-gradient(rgba(255,255,255,.03) 1px,transparent 1px),
                     linear-gradient(90deg,rgba(255,255,255,.03) 1px,transparent 1px);
    background-size:50px 50px;
}
@keyframes ab-float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-14px)} }
.ab-orb { position:absolute; border-radius:50%; filter:blur(90px); pointer-events:none; }
.ab-orb--a { width:480px;height:480px;background:rgba(0,128,128,.22);top:-120px;right:-80px;animation:ab-float 9s ease-in-out infinite; }
.ab-orb--b { width:320px;height:320px;background:rgba(255,92,0,.13);bottom:40px;left:-60px;animation:ab-float 11s ease-in-out infinite 3s; }

.ab-hero__inner { position:relative;z-index:2;text-align:center;padding-bottom:64px; }

.ab-hero__badge {
    display:inline-flex;align-items:center;gap:8px;
    background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.18);
    border-radius:99px;padding:6px 16px;margin-bottom:22px;
    font-size:11px;font-weight:500;color:rgba(255,255,255,.82);backdrop-filter:blur(8px);
}
.ab-hero__badge span { width:7px;height:7px;border-radius:50%;background:#4ade80;display:inline-block; }

.ab-hero__h1 {
    font-size:clamp(1.9rem,4vw,3rem);font-weight:800;color:#fff;
    line-height:1.14;margin-bottom:18px;letter-spacing:-.4px;
}
.ab-hero__h1 em { font-style:normal;color:#FF5C00; }
.ab-hero__sub {
    font-size:.95rem;color:rgba(255,255,255,.68);
    line-height:1.82;max-width:580px;margin:0 auto 36px;
}
.ab-hero__cta { display:flex;gap:12px;justify-content:center;flex-wrap:wrap; }

.ab-btn {
    display:inline-flex;align-items:center;gap:8px;
    font-family:'Poppins',sans-serif;font-weight:600;border-radius:11px;
    text-decoration:none;cursor:pointer;transition:all .22s;border:none;
    padding:13px 26px;font-size:.88rem;
}
.ab-btn--primary { background:linear-gradient(135deg,#FF5C00,#ff8840);color:#fff;box-shadow:0 5px 20px rgba(255,92,0,.3); }
.ab-btn--primary:hover { transform:translateY(-2px);box-shadow:0 8px 28px rgba(255,92,0,.42);color:#fff;text-decoration:none; }
.ab-btn--ghost { background:rgba(255,255,255,.1);color:rgba(255,255,255,.85);border:1px solid rgba(255,255,255,.22); }
.ab-btn--ghost:hover { background:rgba(255,255,255,.18);color:#fff;text-decoration:none; }

.ab-hero__stats {
    display:flex;justify-content:center;gap:40px;flex-wrap:wrap;
    padding:28px 0;border-top:1px solid rgba(255,255,255,.1);
}
.ab-hero__stat-val { font-size:1.6rem;font-weight:800;color:#fff;line-height:1; }
.ab-hero__stat-val em { font-style:normal;color:#FF5C00; }
.ab-hero__stat-lbl { font-size:.7rem;color:rgba(255,255,255,.5);margin-top:4px;text-transform:uppercase;letter-spacing:1px; }

.ab-wave { line-height:0; }
.ab-wave svg { display:block;width:100%; }

/* ── LABELS / HEADINGS ── */
.ab-slabel { font-size:10px;font-weight:700;letter-spacing:3px;text-transform:uppercase;color:var(--ab-teal);margin-bottom:10px; }
.ab-stitle { font-size:clamp(1.45rem,2.8vw,2.1rem);font-weight:800;color:var(--ab-t1);line-height:1.18;margin-bottom:10px; }
.ab-ssub   { font-size:.88rem;color:var(--ab-t2);max-width:540px;margin:0 auto 48px;line-height:1.75; }

/* ── FOUNDER ── */
.ab-founder { display:grid;grid-template-columns:1fr 1.4fr;gap:56px;align-items:center;max-width:960px;margin:0 auto; }
@media(max-width:760px){ .ab-founder{grid-template-columns:1fr;gap:32px} }

.ab-founder__img-wrap { position:relative; }
.ab-founder__img {
    width:100%;border-radius:20px;box-shadow:0 24px 64px rgba(0,0,0,.13);
    display:block;object-fit:cover;aspect-ratio:1/1;height:auto;
}
.ab-founder__badge {
    position:absolute;bottom:-16px;right:-16px;
    background:var(--ab-card);border:1px solid var(--ab-border);
    border-radius:14px;padding:12px 18px;
    display:flex;align-items:center;gap:10px;
    box-shadow:0 8px 24px rgba(0,0,0,.1);
}
.ab-founder__badge-ico { width:36px;height:36px;border-radius:10px;background:rgba(0,128,128,.1);display:flex;align-items:center;justify-content:center;font-size:18px;color:var(--ab-teal); }
.ab-founder__badge strong { display:block;font-size:.82rem;font-weight:700;color:var(--ab-t1); }
.ab-founder__badge span   { font-size:.72rem;color:var(--ab-t3); }

/* photo placeholder until the real photo is uploaded */
.ab-photo-ph {
    width:100%;aspect-ratio:1/1;border-radius:20px;box-shadow:0 24px 64px rgba(0,0,0,.13);
    background:linear-gradient(135deg,#011f4b 0%,#013870 50%,#005f6b 100%);
    display:flex;align-items:center;justify-content:center;
    font-size:4.5rem;font-weight:800;color:rgba(255,255,255,.9);letter-spacing:2px;
}
.ab-team-sep { max-width:960px;margin:72px auto;border:0;border-top:1px solid var(--ab-border); }

.ab-founder__body p { font-size:.9rem;color:var(--ab-t2);line-height:1.82;margin-bottom:16px; }
.ab-founder__body p:last-child { margin-bottom:0; }
.ab-founder__name { font-size:1.5rem;font-weight:800;color:var(--ab-t1);margin-bottom:6px; }
.ab-founder__role { font-size:.82rem;color:var(--ab-teal);font-weight:600;letter-spacing:.5px;margin-bottom:20px; }

/* ── TIMELINE CARDS ── */
.ab-timeline { display:flex;flex-direction:column;gap:20px;max-width:860px;margin:0 auto; }
@media(max-width:640px){ .ab-tl-card{padding:22px 18px} }
.ab-tl-card {
    display:flex;gap:20px;align-items:flex-start;
    background:var(--ab-card);border:1px solid var(--ab-border);
    border-radius:16px;padding:28px 26px;
    transition:transform .25s,box-shadow .25s,border-color .25s;
    position:relative;overflow:hidden;
}
.ab-tl-card::before {
    content:'';position:absolute;top:0;left:0;width:3px;height:0;
    background:linear-gradient(to bottom,var(--ab-teal),var(--ab-orange));
    transition:height .3s;
}
.ab-tl-card:hover::before { height:100%; }
.ab-tl-card:hover { transform:translateY(-3px);box-shadow:0 12px 36px rgba(0,0,0,.08);border-color:rgba(0,128,128,.22); }

.ab-tl-num {
    width:44px;height:44px;border-radius:50%;flex-shrink:0;
    background:linear-gradient(135deg,var(--ab-navy),var(--ab-teal));
    color:#fff;font-weight:800;font-size:1rem;
    display:flex;align-items:center;justify-content:center;
    box-shadow:0 4px 14px rgba(0,128,128,.28);
}
.ab-tl-card h3 { font-size:.97rem;font-weight:700;color:var(--ab-t1);margin-bottom:8px; }
.ab-tl-card p  { font-size:.85rem;color:var(--ab-t2);line-height:1.75;margin:0; }

/* ── FEATURE CARDS ── */
.ab-feat-grid { display:grid;grid-template-columns:1fr 1fr;gap:20px; }
@media(max-width:640px){ .ab-feat-grid{grid-template-columns:1fr} }

.ab-feat {
    background:var(--ab-card);border:1px solid var(--ab-border);
    border-radius:16px;padding:28px 24px;
    transition:transform .25s,box-shadow .25s,border-color .25s;
    position:relative;overflow:hidden;
}
.ab-feat::before {
    content:'';position:absolute;top:0;left:0;width:3px;height:0;
    background:linear-gradient(to bottom,var(--ab-teal),var(--ab-orange));
    transition:height .3s;
}
.ab-feat:hover::before { height:100%; }
.ab-feat:hover { transform:translateY(-4px);box-shadow:0 14px 40px rgba(0,0,0,.08);border-color:rgba(0,128,128,.22); }
.ab-feat__ico {
    width:48px;height:48px;border-radius:12px;
    background:rgba(0,128,128,.1);
    display:flex;align-items:center;justify-content:center;
    font-size:20px;color:var(--ab-teal);margin-bottom:16px;
    transition:transform .25s;
}
.ab-feat:hover .ab-feat__ico { transform:scale(1.1) rotate(-5deg); }
.ab-feat h3 { font-size:.95rem;font-weight:700;color:var(--ab-t1);margin-bottom:8px; }
.ab-feat p  { font-size:.82rem;color:var(--ab-t2);line-height:1.72;margin:0; }

/* ── MISSION / VISION ── */
.ab-mv-grid { display:grid;grid-template-columns:1fr 1fr;gap:22px;max-width:860px;margin:0 auto; }
@media(max-width:620px){ .ab-mv-grid{grid-template-columns:1fr} }

.ab-mv-card {
    border-radius:18px;padding:32px;border:2px solid;background:var(--ab-card);
    transition:transform .25s,box-shadow .25s;
}
.ab-mv-card:hover { transform:translateY(-4px);box-shadow:0 14px 40px rgba(0,0,0,.08); }
.ab-mv-card--mission { border-color:rgba(255,92,0,.2); }
.ab-mv-card--vision  { border-color:rgba(0,128,128,.2); }
.ab-mv-head { display:flex;align-items:center;gap:14px;margin-bottom:16px; }
.ab-mv-ico  { width:48px;height:48px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0; }
.ab-mv-ico--mission { background:rgba(255,92,0,.1);color:#FF5C00; }
.ab-mv-ico--vision  { background:rgba(0,128,128,.1);color:#008080; }
.ab-mv-card h3 { font-size:1.1rem;font-weight:800;color:var(--ab-t1);margin:0; }
.ab-mv-card p  { font-size:.88rem;color:var(--ab-t2);line-height:1.78;margin:0; }

/* ── WHY CARDS ── */
.ab-why-grid { display:grid;grid-template-columns:repeat(3,1fr);gap:20px;max-width:900px;margin:0 auto; }
@media(max-width:720px){ .ab-why-grid{grid-template-columns:1fr 1fr} }
@media(max-width:480px){ .ab-why-grid{grid-template-columns:1fr} }

.ab-why-card {
    background:var(--ab-card);border:1px solid var(--ab-border);
    border-radius:16px;padding:28px 22px;text-align:center;
    transition:transform .25s,box-shadow .25s,border-color .25s;
}
.ab-why-card:hover { transform:translateY(-4px);box-shadow:0 14px 40px rgba(0,0,0,.08);border-color:rgba(0,128,128,.22); }
.ab-why-ico {
    width:52px;height:52px;border-radius:50%;
    background:linear-gradient(135deg,#FF5C00,#ff8840);
    display:flex;align-items:center;justify-content:center;
    font-size:20px;color:#fff;margin:0 auto 16px;
    box-shadow:0 5px 16px rgba(255,92,0,.28);
}
.ab-why-card h3 { font-size:.9rem;font-weight:700;color:var(--ab-t1);margin-bottom:8px; }
.ab-why-card p  { font-size:.8rem;color:var(--ab-t2);line-height:1.7;margin:0; }

/* ── AREAS ── */
.ab-area-pill {
    padding:8px 18px;background:var(--ab-card);border:1px solid var(--ab-border);
    border-radius:99px;font-size:.8rem;font-weight:500;color:var(--ab-t2);
    transition:all .2s;cursor:default;
}
.ab-area-pill:hover { border-color:var(--ab-teal);color:var(--ab-teal);background:rgba(0,128,128,.05); }

/* ── CTA ── */
.ab-cta {
    position:relative;overflow:hidden;
    background:linear-gradient(135deg,#011f4b 0%,#013870 50%,#005f6b 100%);
    padding:80px 0;text-align:center;
}
.ab-cta__grid {
    position:absolute;inset:0;
    background-image:linear-gradient(rgba(255,255,255,.03) 1px,transparent 1px),
                     linear-gradient(90deg,rgba(255,255,255,.03) 1px,transparent 1px);
    background-size:50px 50px;
}
.ab-cta__inner { position:relative;z-index:2; }
.ab-cta h2 { font-size:clamp(1.5rem,3vw,2.2rem);font-weight:800;color:#fff;margin-bottom:14px; }
.ab-cta h2 em { font-style:normal;color:#FF5C00; }
.ab-cta p  { font-size:.92rem;color:rgba(255,255,255,.68);max-width:520px;margin:0 auto 32px;line-height:1.8; }
</style>

@php
    $abReviews = config('google_reviews.total');
    try { $abGuides = \App\Models\BlogPost::where('status', 'published')->count(); } catch (\Throwable $e) { $abGuides = 0; }
    $abWaPlot = 'https://wa.me/' . config('contact.wa') . '?text=' . rawurlencode('Hi, I want to buy a plot / flat in Lucknow.');
@endphp

{{-- ════════════════════════════════════════
     HERO
════════════════════════════════════════ --}}
<section class="ab ab-hero">
    <div class="ab-hero__grid"></div>
    <div class="ab-orb ab-orb--a"></div>
    <div class="ab-orb ab-orb--b"></div>

    <div class="ab-c ab-hero__inner">
        <div class="ab-hero__badge">
            <span></span> Est. 2025 · Lucknow
        </div>

        <h1 class="ab-hero__h1">
            Buy property in Lucknow,<br><em>checked before you pay</em>
        </h1>
        <p class="ab-hero__sub">
            DSD Properties is a Lucknow team that sells plots and flats from authorised sellers, verifies property papers for any buyer, and explains LDA in plain language.
        </p>

        <div class="ab-hero__stats">
            <div>
                <div class="ab-hero__stat-val">2025</div>
                <div class="ab-hero__stat-lbl">Started</div>
            </div>
            <div>
                <div class="ab-hero__stat-val">₹5,000</div>
                <div class="ab-hero__stat-lbl">Fixed verification fee</div>
            </div>
            <div>
                <div class="ab-hero__stat-val">{{ $abReviews }}<em>+</em></div>
                <div class="ab-hero__stat-lbl">Google reviews</div>
            </div>
            @if($abGuides > 0)
            <div>
                <div class="ab-hero__stat-val">{{ $abGuides }}</div>
                <div class="ab-hero__stat-lbl">Guides published</div>
            </div>
            @endif
        </div>
    </div>

    <div class="ab-wave">
        <svg viewBox="0 0 1440 56" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
            <path d="M0 56L1440 56L1440 28C1200 0 960 0 720 28C480 56 240 56 0 28L0 56Z" fill="var(--bg-primary,#fff)"/>
        </svg>
    </div>
</section>

{{-- ════════════════════════════════════════
     A LITTLE BIT ABOUT US
════════════════════════════════════════ --}}
<section class="ab" style="padding:72px 0 40px;background:var(--bg-primary);">
    <div class="ab-c" style="max-width:760px;">
        <div class="ab-rv" style="--rd:.05s">
            <p class="ab-slabel">About Us</p>
            <h2 class="ab-stitle">A little bit about us</h2>
            <p style="font-size:.95rem;color:var(--ab-t2);line-height:1.85;margin-bottom:14px;">
                In Lucknow, a plot can look perfect and still be illegal. The papers may not match the land records, the colony may have no LDA approval, or the project may not be registered with RERA. Most buyers only find out after they have paid.
            </p>
            <p style="font-size:.95rem;color:var(--ab-t2);line-height:1.85;margin:0;">
                We exist to stop that. We do two things. We sell plots and flats in Lucknow from authorised sellers and dealers. And before you buy any property, from us or from anyone else, we check its papers and approvals. Alongside, we write about LDA in simple English so you understand what you are buying.
            </p>
        </div>
    </div>
</section>

{{-- ════════════════════════════════════════
     OUR STORY
════════════════════════════════════════ --}}
<section class="ab" style="padding:72px 0 80px;background:var(--color-light-teal,#e0f2f1);">
    <div class="ab-c">
        <div class="text-center mb-12 ab-rv" style="--rd:.05s;text-align:center;margin-bottom:40px;">
            <p class="ab-slabel">Our Story</p>
            <h2 class="ab-stitle">How we started</h2>
        </div>

        <div class="ab-timeline">
            <div class="ab-tl-card ab-rv" style="--rd:.1s">
                <div>
                    <h3>Summer 2025</h3>
                    <p>In the summer of 2025, the newspapers carried the same story almost every day: LDA was demolishing homes across Lucknow. They were houses families had built on plots sold without LDA approval or RERA registration, and many people lost the home they had saved for years to build.</p>
                    <p style="margin-top:10px;">Reading those reports every morning, we kept asking one question: why is this happening, and why did nobody check the papers before these families paid? There was no simple way for an ordinary buyer to do it. We saw a chance to help people who had lost their homes find a safe, legal one, and to make sure every new buyer could check a property before buying it. So we started researching how approvals, land records and documents can actually be checked.</p>
                </div>
            </div>

            <div class="ab-tl-card ab-rv" style="--rd:.18s">
                <div>
                    <h3>October 2025</h3>
                    <p>From that research, we launched our <a href="/services/property-verification-lucknow" style="color:var(--ab-teal);font-weight:600;">property verification service</a>, starting in Mohanlalganj tehsil. Before you pay, we check the property's papers and approvals and tell you plainly whether it is safe to buy.</p>
                    <p style="margin-top:10px;">In the very first month, we verified properties for more than 6 clients. Two of them were being sold the wrong property. That told us how much this check was needed, so we took the service from Mohanlalganj to every tehsil of Lucknow and across the whole city.</p>
                </div>
            </div>

            <div class="ab-tl-card ab-rv" style="--rd:.26s">
                <div>
                    <h3>February 2026</h3>
                    <p>We noticed that people knew very little about LDA too, and that fraud was being done in LDA's name. So we wrote about LDA's new <a href="/blog/it-city-lucknow-lda-plots-guide-2026" style="color:var(--ab-teal);font-weight:600;">IT City scheme</a>, at a time when there was almost no information about it on the internet. Within a few days, a lot of people were reaching out to us after reading it.</p>
                    <p style="margin-top:10px;">So we kept going. We wrote about all of LDA's core <a href="/lda-schemes" style="color:var(--ab-teal);font-weight:600;">schemes</a>, then legal guides for buyers, and saw the same interest each time.</p>
                </div>
            </div>

            <div class="ab-tl-card ab-rv" style="--rd:.34s">
                <div>
                    <h3>Summer 2026</h3>
                    <p>Buyers whose property failed our verification started asking us the obvious next question: "This one is disputed. Then which property should I buy?"</p>
                    <p style="margin-top:10px;">Around the same time, we met Praveen. He was living in Dubai and wanted a plot in LDA's IT City, and he was stuck. He could not find a seller he could trust. Every seller quoted a different price for the same kind of plot, and the gaps were huge. From thousands of kilometres away, he had no way to tell which property was genuine, or how to get the right one at a fair price.</p>
                    <p style="margin-top:10px;">When we spoke, Praveen told us this was not just his problem. Almost every NRI buying in Lucknow runs into it. Our buyers needed a safe property to buy, and NRIs like him needed someone on the ground they could trust. So Praveen joined us, and together we started selling property, working only with authorised sellers.</p>
                    <p style="margin-top:10px;">Today we do both. We sell plots and flats in Lucknow from authorised sellers and dealers, and we verify property for anyone who is buying, from us or from anyone else.</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ════════════════════════════════════════
     VALUES
════════════════════════════════════════ --}}
<section class="ab" style="padding:80px 0;background:var(--bg-primary);">
    <div class="ab-c">
        <div class="text-center mb-12 ab-rv" style="--rd:.05s;text-align:center;margin-bottom:40px;">
            <p class="ab-slabel">What We Believe</p>
            <h2 class="ab-stitle">Our values</h2>
        </div>

        <div class="ab-feat-grid" style="max-width:880px;margin:0 auto;">
            <div class="ab-feat ab-rv" style="--rd:.1s">
                <div class="ab-feat__ico"><i class="fas fa-search"></i></div>
                <h3>1. Check before you pay</h3>
                <p>Every paper, every approval, every claim is checked before money changes hands. Not after.</p>
            </div>

            <div class="ab-feat ab-rv" style="--rd:.17s">
                <div class="ab-feat__ico"><i class="fas fa-landmark"></i></div>
                <h3>2. Official records only</h3>
                <p>We rely on LDA, RERA and land records, not on what a dealer says or what people have heard.</p>
            </div>

            <div class="ab-feat ab-rv" style="--rd:.24s">
                <div class="ab-feat__ico"><i class="fas fa-hand-paper"></i></div>
                <h3>3. No pressure to buy</h3>
                <p>If a property is not safe, we tell you to walk away, even when that means no sale for us.</p>
            </div>

            <div class="ab-feat ab-rv" style="--rd:.31s">
                <div class="ab-feat__ico"><i class="fas fa-comment-dots"></i></div>
                <h3>4. Plain language</h3>
                <p>No jargon. We explain the papers and the rules so you understand them yourself.</p>
            </div>
        </div>
    </div>
</section>

{{-- ════════════════════════════════════════
     MEET THE TEAM
════════════════════════════════════════ --}}
<section class="ab" style="padding:80px 0;background:var(--color-light-teal,#e0f2f1);">
    <div class="ab-c">
        <div class="text-center mb-12 ab-rv" style="--rd:.05s;text-align:center;margin-bottom:40px;">
            <p class="ab-slabel">The People</p>
            <h2 class="ab-stitle">Meet the team</h2>
        </div>

        <div class="ab-founder">
            <div class="ab-founder__img-wrap ab-rv" style="--rd:.05s">
                {{-- Placeholder: replace with Dheer's photo (images/team/dheer-singh.webp) --}}
                <div class="ab-photo-ph" role="img" aria-label="Dheer Singh — Founder &amp; CEO of DSD Properties">DS</div>
                <div class="ab-founder__badge">
                    <div class="ab-founder__badge-ico"><i class="fas fa-code"></i></div>
                    <div>
                        <strong>Software → Real Estate</strong>
                        <span>Senior Dev turned Founder</span>
                    </div>
                </div>
            </div>

            <div class="ab-rv" style="--rd:.15s">
                <p class="ab-slabel">The Founder</p>
                <h2 class="ab-stitle" style="text-align:left;margin-bottom:4px;">Meet Dheer Singh</h2>
                <p class="ab-founder__role">Founder &amp; CEO</p>

                <p class="ab-founder__body" style="font-size:.9rem;color:var(--ab-t2);line-height:1.82;margin-bottom:16px;">
                    Hi, I'm Dheer Singh, founder of DSD Properties. Before this, I worked as a Senior Software Developer, where I built a strong understanding of data, systems, and solving real-world problems.
                </p>
                <p class="ab-founder__body" style="font-size:.9rem;color:var(--ab-t2);line-height:1.82;margin-bottom:28px;">
                    I read the newspaper every day, and in the summer of 2025 it was full of LDA demolishing home after home in Lucknow — houses that families had built on plots sold without LDA or RERA approval. I kept wondering why this was happening. DSD Properties started from that summer, with one aim: no buyer should lose their home because nobody checked the papers before they paid.
                </p>

                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                    <a href="/contact-us" class="ab-btn ab-btn--primary" style="font-size:.82rem;padding:11px 20px;">
                        Talk to Dheer
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                    </a>
                    <a href="https://www.linkedin.com/in/dheer-singh-416370137/" target="_blank" rel="noopener"
                       style="display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:11px;border:1.5px solid var(--ab-border);font-size:.82rem;font-weight:600;color:var(--ab-t2);text-decoration:none;transition:all .2s;font-family:'Poppins',sans-serif;">
                        <i class="fab fa-linkedin" style="color:#0077b5;"></i> LinkedIn
                    </a>
                </div>
            </div>
        </div>

        <hr class="ab-team-sep">

        {{-- CO-FOUNDER --}}
        <div class="ab-founder">
            <div class="ab-founder__img-wrap ab-rv" style="--rd:.05s">
                <img src="{{ asset('images/team/praveen.webp') }}"
                     alt="Praveen — Co-Founder, NRI Desk at DSD Properties"
                     class="ab-founder__img" width="600" height="600" loading="lazy">
                <div class="ab-founder__badge">
                    <div class="ab-founder__badge-ico"><i class="fas fa-bug"></i></div>
                    <div>
                        <strong>10+ yrs Software QA</strong>
                        <span>Checks every edge case</span>
                    </div>
                </div>
            </div>

            <div class="ab-rv" style="--rd:.15s">
                <p class="ab-slabel">Co-Founder</p>
                <h2 class="ab-stitle" style="text-align:left;margin-bottom:4px;">Meet Praveen</h2>
                <p class="ab-founder__role">Co-Founder, NRI Desk</p>

                <p class="ab-founder__body" style="font-size:.9rem;color:var(--ab-t2);line-height:1.82;margin-bottom:16px;">
                    I'm Praveen. I've spent over 10 years as a software quality engineer — my job is finding the edge cases that break things before they break you.
                </p>
                <p class="ab-founder__body" style="font-size:.9rem;color:var(--ab-t2);line-height:1.82;margin-bottom:16px;">
                    I studied in Lucknow, and since then life has taken me through Jaipur, Mumbai, Noida, Abu Dhabi and Dubai. But Lucknow never stopped being home.
                </p>
                <p class="ab-founder__body" style="font-size:.9rem;color:var(--ab-t2);line-height:1.82;margin-bottom:16px;">
                    When I bought property myself — in my hometown Jaunpur, and then in Lucknow's IT City and Wellness City — I hit the wall every NRI knows: no reliable information, and no one on the ground you can actually trust. I got through it the only way I know how: checking everything like a QA engineer. Every document, every date, every claim.
                </p>
                <p class="ab-founder__body" style="font-size:.9rem;color:var(--ab-t2);line-height:1.82;margin-bottom:28px;">
                    Now I bring that same edge-case mindset to your purchase. From verification to registry, checked the way I'd check it with my own money — because I have.
                </p>

                <a href="https://www.linkedin.com/in/jaiswalkpraveen/" target="_blank" rel="noopener"
                   style="display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:11px;border:1.5px solid var(--ab-border);font-size:.82rem;font-weight:600;color:var(--ab-t2);text-decoration:none;transition:all .2s;font-family:'Poppins',sans-serif;">
                    <i class="fab fa-linkedin" style="color:#0077b5;"></i> LinkedIn
                </a>
                <a href="mailto:praveen@dsdproperties.in"
                   style="display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:11px;border:1.5px solid var(--ab-border);font-size:.82rem;font-weight:600;color:var(--ab-t2);text-decoration:none;transition:all .2s;font-family:'Poppins',sans-serif;margin:8px 0 0 8px;">
                    <i class="fas fa-envelope" style="color:#0f766e;"></i> praveen@dsdproperties.in
                </a>
            </div>
        </div>

        <hr class="ab-team-sep">

        {{-- LEGAL --}}
        <div class="ab-founder">
            <div class="ab-founder__img-wrap ab-rv" style="--rd:.05s">
                <img src="{{ asset('images/team/arun-mishra.webp') }}"
                     alt="Advocate Arun Shankar Mishra — Legal, DSD Properties"
                     class="ab-founder__img" width="600" height="600" loading="lazy">
                <div class="ab-founder__badge">
                    <div class="ab-founder__badge-ico"><i class="fas fa-balance-scale"></i></div>
                    <div>
                        <strong>4+ yrs · Revenue Law</strong>
                        <span>LL.B., Enrolled Advocate</span>
                    </div>
                </div>
            </div>

            <div class="ab-rv" style="--rd:.15s">
                <p class="ab-slabel">Legal</p>
                <h2 class="ab-stitle" style="text-align:left;margin-bottom:4px;">Arun Shankar Mishra</h2>
                <p class="ab-founder__role">Advocate, Revenue &amp; Real Estate Law · Legal Team</p>

                <p class="ab-founder__body" style="font-size:.9rem;color:var(--ab-t2);line-height:1.82;margin-bottom:16px;">
                    Arun Shankar Mishra is an LL.B.-qualified advocate enrolled with the Bar Council of Uttar Pradesh. He practises at the High Court in Lucknow, and has more than four years of experience in revenue (rajasv) and real estate law.
                </p>
                <p class="ab-founder__body" style="font-size:.9rem;color:var(--ab-t2);line-height:1.82;margin-bottom:16px;">
                    Revenue law is where most land problems in and around Lucknow begin: who the khatauni shows as the owner, whether mutation (dakhil-kharij) has been done, what the land is recorded as, and whether the title passes cleanly from one seller to the next. This is the work Arun does every day.
                </p>
                <p class="ab-founder__body" style="font-size:.9rem;color:var(--ab-t2);line-height:1.82;margin-bottom:0;">
                    He leads the legal side of our <a href="/services/property-verification-lucknow" style="color:var(--ab-teal);font-weight:600;">property verification</a> work, so the papers behind a property are checked by a lawyer who knows land records before you pay.
                </p>
            </div>
        </div>
    </div>
</section>

{{-- ════════════════════════════════════════
     CTA
════════════════════════════════════════ --}}
<section class="ab ab-cta">
    <div class="ab-cta__grid"></div>
    <div class="ab-c ab-cta__inner">
        <div class="ab-rv" style="--rd:.05s">
            <p class="ab-slabel" style="color:rgba(255,255,255,.5);">Buying in Lucknow?</p>
            <h2>Buy right, <em>check before you pay</em></h2>
            <p>Looking for a plot or flat in Lucknow? Ask us about properties from authorised sellers. Already found one? Get its papers and approvals verified for a fixed ₹5,000.</p>
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="/services/property-verification-lucknow" class="ab-btn ab-btn--primary">
                    Verify a property · ₹5,000
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
                <a href="{{ $abWaPlot }}" target="_blank" rel="noopener" class="ab-btn ab-btn--ghost">
                    <i class="fab fa-whatsapp"></i> Buy a plot or flat
                </a>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const observer = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); }
        });
    }, { threshold: 0.12 });
    document.querySelectorAll('.ab-rv').forEach(el => observer.observe(el));
});
</script>
@endsection
