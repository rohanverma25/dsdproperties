{{--
    Latest news list for a blog post, from the /news section.
    Used by the blog shortcode [news:category:count] or [news:category:count:en]
    e.g. [news:it-city:5:en]. Each story shows its date and one short line
    (first sentence of its summary), not a link, so readers stay on the post;
    the button below opens the full news list. With lang "en" the English
    version's summary is used when one is published.
--}}
@php
    // Hindi posts: Hindi stories. English posts: only stories published in English.
    $nlQuery = $lang === 'en'
        ? \App\Models\NewsArticle::published()->where('lang', 'en')
        : \App\Models\NewsArticle::published()->listed();
    $nlItems = $nlQuery
        ->byCategory($category)
        ->orderBy('created_at', 'desc')
        ->take($count)
        ->get()
        ->map(function ($n) {
            // One short line about the story: the first sentence of its summary.
            $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($n->summary ?: $n->title))));
            if (preg_match('/^(.{40,}?[।.!?])(\s|$)/u', $text, $m)) {
                $text = $m[1];
            }
            return (object) ['text' => $text, 'date' => $n->created_at];
        });
    $nlLabel = \App\Models\NewsArticle::CATEGORIES[$category]['label'] ?? 'Property';
    $isEn = $lang === 'en';
@endphp
@if ($nlItems->isNotEmpty())
<section class="dsd-nl" aria-label="{{ $isEn ? 'Latest update' : 'ताज़ा अपडेट' }}">
    <h4 class="dsd-nl-hd">🔴 {{ $isEn ? 'Latest Update' : 'ताज़ा अपडेट' }} — {{ $nlItems->first()->date->format('j F Y') }}</h4>
    <ul class="dsd-nl-list">
        @foreach ($nlItems as $item)
            <li><strong>{{ $item->date->format('j M Y') }}:</strong> {{ $item->text }}</li>
        @endforeach
    </ul>
    <a class="dsd-nl-more" href="{{ route('news.index', ['category' => $category]) }}">{{ $isEn ? "Read all {$nlLabel} news" : "{$nlLabel} की सभी खबरें पढ़ें" }} &rarr;</a>
</section>
<style>
.dsd-nl{margin:22px 0;background:#fff8f3;border:1px solid #fde4d3;border-left:5px solid #FF5C00;border-radius:16px;padding:18px 20px 16px}
.dsd-nl .dsd-nl-hd{color:#FF5C00!important;font-size:16px!important;font-weight:700!important;margin:0 0 12px!important;line-height:1.4!important;border:0!important;padding:0!important}
.dsd-nl .dsd-nl-list{list-style:none!important;padding:0!important;margin:0!important}
.dsd-nl .dsd-nl-list li{position:relative;padding:0 0 0 26px!important;margin:0 0 12px!important;font-size:15px!important;line-height:1.65!important;color:#334155!important;list-style:none!important}
.dsd-nl .dsd-nl-list li:before{content:"→";position:absolute;left:0;top:0;color:#FF5C00;font-weight:700}
.dsd-nl .dsd-nl-list li::marker{content:""}
.dsd-nl .dsd-nl-list strong{color:#1f2937}
.dsd-nl .dsd-nl-more{display:inline-block;margin:2px 0 0 26px;color:#FF5C00!important;font-weight:700;font-size:14.5px;text-decoration:underline!important;text-underline-offset:3px}
</style>
@endif
