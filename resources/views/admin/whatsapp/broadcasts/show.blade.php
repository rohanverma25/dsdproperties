@extends('admin.layouts.app')
@section('page-title', $broadcast->name)

@section('content')
@php
    $cfg = config('whatsapp.broadcast');
    $windows = collect($cfg['windows'])->map(fn ($w) => $w[0] . '–' . $w[1])->implode(' and ');
    $batchNames = [
        1 => 'Batch 1 — this month, talked before (message A)',
        2 => 'Batch 2 — last month, talked before (message A)',
        3 => 'Batch 3 — recent, never got a reply (message B)',
        4 => 'Batch 4 — older enquiries',
    ];
    $kindBadge = ['yes' => 'badge-green', 'no' => 'badge-slate', 'angry' => 'badge-rose', 'other' => 'badge-teal'];
@endphp

<style>
    .bc-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap: .75rem; }
    .bc-stat { border: 1px solid #e2e8f0; border-radius: .75rem; padding: .6rem .8rem; background: #fff; }
    .bc-stat b { display: block; font-size: 1.35rem; color: #011f4b; line-height: 1.2; }
    .bc-stat span { font-size: .72rem; color: #64748b; text-transform: uppercase; letter-spacing: .04em; }
    .bc-previews { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; }
    .bc-bubble { white-space: pre-wrap; background: #dcf8c6; border-radius: .75rem; padding: .75rem .9rem; font-size: .85rem; line-height: 1.45; color: #111; }
    .bc-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
    .bc-table th { text-align: left; font-size: .7rem; text-transform: uppercase; letter-spacing: .04em; color: #64748b; padding: .45rem .5rem; border-bottom: 1px solid #e2e8f0; }
    .bc-table td { padding: .45rem .5rem; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
    .bc-table tr.is-skipped td { color: #94a3b8; }
    .bc-log { max-height: 220px; overflow-y: auto; font-size: .8rem; }
    .bc-log li { padding: .2rem 0; border-bottom: 1px dashed #e2e8f0; }
</style>

<div class="mx-auto max-w-5xl" x-data="broadcastRunner(@js([
        'running' => $broadcast->status === 'running',
        'url'     => route('admin.whatsapp.broadcasts.send-next', $broadcast),
    ]))">

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">
                <a href="{{ route('admin.whatsapp.broadcasts.index') }}" class="hover:text-brandNavy">Broadcasts</a>
            </p>
            <h1 class="text-2xl font-bold leading-tight text-brandNavy">{{ $broadcast->name }}</h1>
        </div>
        <div class="flex items-center gap-2">
            <span @class([
                'badge-green' => $broadcast->status === 'running',
                'badge-amber' => $broadcast->status === 'paused',
                'badge-slate' => in_array($broadcast->status, ['draft', 'done'], true),
            ])>{{ ucfirst($broadcast->status) }}</span>

            @if($broadcast->status === 'running')
                <form method="post" action="{{ route('admin.whatsapp.broadcasts.pause', $broadcast) }}">@csrf
                    <button class="btn-danger btn-sm"><i class="fa-solid fa-pause"></i> Pause</button>
                </form>
            @elseif($broadcast->status !== 'done')
                <form method="post" action="{{ route('admin.whatsapp.broadcasts.start', $broadcast) }}"
                      onsubmit="return confirm('Start sending? {{ $counts['pending'] }} numbers are on the list. Messages go out one at a time, only while this page is open, within the daily limit.')">@csrf
                    <button class="btn-teal btn-sm"><i class="fa-solid fa-play"></i> {{ $broadcast->status === 'paused' ? 'Resume' : 'Start' }}</button>
                </form>
            @endif
        </div>
    </div>

    @foreach(['success' => 'success', 'info' => 'info', 'error' => 'danger'] as $key => $tone)
        @if(session($key))<div class="alert-{{ $tone }} mb-4">{{ session($key) }}</div>@endif
    @endforeach
    @if($errors->any())
        <div class="alert-danger mb-4"><ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @if($broadcast->status === 'paused' && $broadcast->pause_reason)
        <div class="alert-danger mb-4"><b>Paused:</b> {{ $broadcast->pause_reason }}</div>
    @endif

    <section class="card-p mb-5">
        <div class="bc-stats">
            <div class="bc-stat"><b>{{ $counts['pending'] }}</b><span>To send</span></div>
            <div class="bc-stat"><b>{{ $counts['sent'] }}</b><span>Sent</span></div>
            <div class="bc-stat"><b>{{ $counts['replied'] }}</b><span>Replied</span></div>
            <div class="bc-stat"><b>{{ $counts['yes'] }}</b><span>Yes</span></div>
            <div class="bc-stat"><b>{{ $counts['no'] }}</b><span>No</span></div>
            <div class="bc-stat"><b>{{ $counts['angry'] }}</b><span>Angry</span></div>
            <div class="bc-stat"><b>{{ $counts['failed'] }}</b><span>Failed</span></div>
            <div class="bc-stat"><b>{{ $counts['skipped'] }}</b><span>Skipped</span></div>
        </div>
        <p class="help mt-3">
            Today (all broadcasts): <b>{{ $today['sent'] }} / {{ $today['limit'] }}</b> sent.
            Limits: {{ implode(' → ', $cfg['daily_ramp']) }} a day, at most {{ $cfg['hourly_cap'] }} an hour,
            {{ $cfg['gap_min'] / 60 }}–{{ $cfg['gap_max'] / 60 }} min apart{{ $windows !== '' ? ', only ' . $windows . ' (IST)' : ', any time of day' }}.
            Auto-pause after {{ $cfg['max_consecutive_failures'] }} failures in a row, 10 numbers not on WhatsApp,
            or {{ $cfg['max_angry_per_day'] }} angry replies in a day.
            @if($byDay->isNotEmpty())
                <br>By day: @foreach($byDay as $d => $n){{ \Illuminate\Support\Carbon::parse($d)->format('d M') }}: {{ $n }}@if(! $loop->last), @endif @endforeach
            @endif
        </p>
    </section>

    {{-- The sender. Only works while this page is open; the server decides if and when. --}}
    @if($broadcast->status === 'running')
        <section class="card-p mb-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-brandNavy"><i class="fa-solid fa-satellite-dish"></i> Sending</h2>
                <span class="text-sm text-slate-500" x-text="statusLine"></span>
            </div>
            <p class="help">Keep this page open while sending. Close it (or press Pause) and nothing more goes out.
                @unless($inWindow) Outside sending hours now — next window {{ $nextWindow->format('D H:i') }}. @endunless
                Reply to every YES within 10–15 minutes.</p>
            <ul class="bc-log mt-2">
                <template x-for="l in log" :key="l.id">
                    <li><span class="font-mono text-slate-400" x-text="l.at"></span> <span x-text="l.text"></span></li>
                </template>
            </ul>
        </section>
    @endif

    <section class="card-p mb-5">
        <h2 class="mb-3 text-base font-bold text-brandNavy">How the message looks</h2>
        <div class="bc-previews">
            <div><p class="mb-1 text-xs font-semibold text-slate-500">A — talked before</p><div class="bc-bubble">{{ $previewA }}</div></div>
            <div><p class="mb-1 text-xs font-semibold text-slate-500">B — never got a reply</p><div class="bc-bubble">{{ $previewB }}</div></div>
        </div>

        @if($broadcast->status !== 'running' && $broadcast->status !== 'done')
            <details class="mt-4">
                <summary class="cursor-pointer text-sm font-semibold text-brandNavy">Edit the message</summary>
                <form method="post" action="{{ route('admin.whatsapp.broadcasts.update', $broadcast) }}" class="mt-3">
                    @csrf @method('put')
                    <input type="hidden" name="name" value="{{ $broadcast->name }}">
                    @include('admin.whatsapp.broadcasts.partials.message-fields', ['a' => $broadcast->body_a, 'b' => $broadcast->body_b])
                    <button class="btn-teal btn-sm">Save message</button>
                </form>
            </details>
        @endif
    </section>

    <section class="card-p">
        <h2 class="text-base font-bold text-brandNavy">The list</h2>
        <p class="help mb-3">Sent in this order, top to bottom. Use Skip to take anyone off before they are sent to.</p>

        <div class="overflow-x-auto">
            @foreach($recipients->groupBy('batch') as $batch => $rows)
                <h3 class="mb-1 mt-4 text-sm font-bold text-brandNavy">{{ $batchNames[$batch] ?? 'Batch ' . $batch }}
                    <span class="font-normal text-slate-500">({{ $rows->where('status', '!=', 'skipped')->count() }} to send, {{ $rows->where('status', 'skipped')->count() }} skipped)</span></h3>
                <table class="bc-table">
                    <thead><tr><th>#</th><th>Number</th><th>Name</th><th>First message</th><th>Msg</th><th>Status</th><th>Reply</th><th></th></tr></thead>
                    <tbody>
                    @foreach($rows as $r)
                        @php $rep = $replies[$r->id] ?? null; @endphp
                        <tr @class(['is-skipped' => $r->status === 'skipped'])>
                            <td class="text-slate-400">{{ $r->position }}</td>
                            <td class="whitespace-nowrap font-mono">
                                <a href="{{ route('admin.whatsapp.chat', $r->wa_chat_id) }}" class="hover:text-brandTeal" target="_blank">{{ $r->phone_display }}</a>
                            </td>
                            <td>{{ $r->name ?: '—' }}</td>
                            <td class="whitespace-nowrap">{{ $r->first_contact_at?->format('d M Y') }}</td>
                            <td>{{ $r->variant }}</td>
                            <td>
                                @switch($r->status)
                                    @case('sent')    <span class="badge-green">Sent {{ $r->sent_at->format('d M H:i') }}</span> @break
                                    @case('failed')  <span class="badge-rose" title="{{ $r->error }}">Failed</span> <span class="text-xs text-rose-600">{{ \Illuminate\Support\Str::limit($r->error, 40) }}</span> @break
                                    @case('skipped') <span class="badge-slate">Skipped</span> <span class="text-xs">{{ $r->skip_reason }}</span> @break
                                    @case('sending') <span class="badge-amber">Sending…</span> @break
                                    @default         <span class="badge-teal">Waiting</span>
                                @endswitch
                            </td>
                            <td>
                                @if($rep && $rep['kind'] !== 'none')
                                    <span class="{{ $kindBadge[$rep['kind']] }}">{{ strtoupper($rep['kind']) }}</span>
                                    <span class="text-xs">{{ \Illuminate\Support\Str::limit($rep['reply'], 60) }}</span>
                                @endif
                            </td>
                            <td>
                                @if(in_array($r->status, ['pending', 'skipped'], true))
                                    <form method="post" action="{{ route('admin.whatsapp.broadcasts.toggle', [$broadcast, $r]) }}">@csrf
                                        <button class="btn-ghost btn-sm">{{ $r->status === 'pending' ? 'Skip' : 'Add back' }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endforeach
        </div>
    </section>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('broadcastRunner', (cfg) => ({
        log: [],
        statusLine: '',
        n: 0,
        timer: null,

        init() {
            if (cfg.running) this.tick();
        },

        add(at, text) {
            this.log.unshift({ id: ++this.n, at, text });
            this.log = this.log.slice(0, 80);
        },

        later(seconds) {
            // Small jitter on top of the server's wait, never faster.
            const ms = (seconds + Math.floor(Math.random() * 6)) * 1000;
            const until = new Date(Date.now() + ms);
            this.statusLine = 'Next check ' + until.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            this.timer = setTimeout(() => this.tick(), ms);
        },

        async tick() {
            this.statusLine = 'Checking…';
            try {
                const res = await fetch(cfg.url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                const d = await res.json();
                this.add(d.at, d.message + ' (today ' + d.sent_today + ', left ' + d.pending + ')');

                if (d.state === 'stopped' || d.state === 'done') {
                    this.statusLine = d.state === 'done' ? 'Finished' : 'Stopped';
                    setTimeout(() => location.reload(), 1500);
                    return;
                }
                this.later(Math.max(5, d.wait));
            } catch (e) {
                this.add(new Date().toLocaleTimeString(), 'Network error — trying again in 2 minutes.');
                this.later(120);
            }
        },
    }));
});
</script>
@endsection
