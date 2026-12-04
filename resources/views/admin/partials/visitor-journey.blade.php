{{--
    What a lead's browser did on the site before (and after) the form:
    every visit with its source and the pages read. Needs a Visitor with
    visits.pageviews loaded. $at = when the form was sent (marks that point).
    Inline styles only: new Tailwind classes would need an asset rebuild.
--}}
@php
    $visits = $visitor->visits;
    $pageCount = $visits->sum(fn ($v) => $v->pageviews->count());
    $short = function ($u) {
        $p = preg_replace('#^https?://[^/]+#', '', (string) $u) ?: '/';
        return \Illuminate\Support\Str::limit($p, 70);
    };
    $source = function ($ref) {
        if (!$ref) return 'direct / app';
        $h = parse_url($ref, PHP_URL_HOST) ?: $ref;
        return preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', $h);
    };
@endphp
<details style="margin-top:8px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;font-size:12px;">
    <summary style="cursor:pointer;padding:6px 10px;color:#1e3a5f;font-weight:600;">
        🧭 Journey: {{ $visitor->visit_count }} {{ \Illuminate\Support\Str::plural('visit', $visitor->visit_count) }}
        · {{ $pageCount }} pages · first seen {{ optional($visitor->first_seen_at)->format('d M') }}
        @if($visitor->city) · {{ $visitor->city }} @endif
        · {{ $visitor->device }}
    </summary>
    <div style="padding:4px 10px 10px;">
        @foreach($visits as $visit)
            <div style="margin-top:6px;">
                <div style="color:#334155;font-weight:600;">
                    Visit {{ $visit->visit_no }} · {{ $visit->created_at->format('d M, g:i A') }}
                    <span style="color:#64748b;font-weight:400;">· from {{ ($visit->source ? $visit->sourceLabel() : $source($visit->referrer)) . ($visit->content ? ' (' . $visit->content . ')' : '') }}@if($visit->city) · {{ $visit->city }}@endif</span>
                </div>
                <ol style="margin:2px 0 0 18px;padding:0;color:#475569;">
                    @foreach($visit->pageviews->take(40) as $pv)
                        @php $after = $at && $pv->created_at->gt($at); @endphp
                        <li style="{{ $after ? 'color:#94a3b8;' : '' }}">
                            <span style="color:#94a3b8;">{{ $pv->created_at->format('g:i') }}</span>
                            <a href="{{ $pv->path }}" target="_blank" rel="noopener" style="color:inherit;text-decoration:none;" title="{{ $pv->path }}">{{ $short($pv->path) }}</a>
                        </li>
                    @endforeach
                    @if($visit->pageviews->count() > 40)
                        <li style="color:#94a3b8;">… {{ $visit->pageviews->count() - 40 }} more</li>
                    @endif
                </ol>
            </div>
        @endforeach
        @if($at)
            <div style="margin-top:6px;color:#059669;">✔ Form sent {{ $at->format('d M, g:i A') }} — greyed pages came after it.</div>
        @endif
    </div>
</details>
