{{--
    One message bubble, server-rendered. Messages that arrive while the page is
    open are rendered by the matching Alpine template in index.blade.php — keep
    the two in step.
--}}
@if($m->is_note)
    {{-- Private note: centred and yellow so it never reads as a sent message. --}}
    <div class="flex justify-center">
        <div class="max-w-[80%] rounded-xl bg-amber-50 px-3 py-2 text-sm text-slate-800 ring-1 ring-amber-200">
            <p class="text-[10px] font-bold uppercase tracking-wide text-amber-800">
                <i class="fa-solid fa-note-sticky"></i> Note · only you see this
            </p>
            <p class="mt-0.5 whitespace-pre-wrap break-words">{{ $m->body }}</p>
            <p class="mt-1 text-right text-[10px] text-slate-500">{{ $m->sent_at->format('d M, g:i a') }}</p>
        </div>
    </div>
@else
<div @class(['flex', 'justify-end' => $m->is_outbound])>
    <div @class([
            'max-w-[80%] rounded-2xl px-3 py-2 text-sm shadow-sm',
            'bg-brandTeal/25 text-slate-900 rounded-br-sm' => $m->is_outbound,
            'bg-white text-slate-800 rounded-bl-sm' => ! $m->is_outbound,
        ])>

        @if($m->is_viewable_image)
            <a href="{{ $m->media_url }}" target="_blank" rel="noopener" class="block">
                <img src="{{ $m->media_url }}" alt="{{ $m->media_name }}" loading="lazy"
                     class="mb-1 max-h-72 w-auto rounded-xl border border-black/5 bg-white object-contain">
            </a>
        @elseif($m->is_playable_audio)
            <audio controls preload="none" src="{{ $m->media_url }}" class="mb-1 w-56 max-w-full"></audio>
        @elseif($m->has_media)
            <a href="{{ $m->media_url }}"
               class="mb-1 flex items-center gap-2.5 rounded-xl bg-black/5 px-3 py-2 hover:bg-black/10">
                <i class="fa-solid fa-file-arrow-down text-slate-500"></i>
                <span class="min-w-0">
                    <span class="block truncate text-xs font-semibold text-slate-700">{{ $m->media_name }}</span>
                    @if($m->media_size_label)
                        <span class="block text-[10px] text-slate-500">{{ $m->media_size_label }}</span>
                    @endif
                </span>
            </a>
        @elseif($m->media_expired)
            <p class="mb-1 rounded-xl bg-black/5 px-3 py-2 text-xs text-slate-600">
                {{ $m->mediaLabel() }}
                <span class="block text-[10px] text-slate-500">File removed after {{ config('whatsapp.media.keep_days') }} days</span>
            </p>
        @endif

        {{-- A media message only shows text when it actually had a caption. --}}
        @if(filled($m->body) || (! $m->has_media && ! $m->media_expired))
            <p class="whitespace-pre-wrap break-words">{{ $m->has_media ? $m->body : $m->preview }}</p>
        @endif

        <p class="mt-1 flex items-center justify-end gap-1.5 text-[10px] text-slate-500">
            <span>{{ $m->sent_at->format('d M, g:i a') }}</span>
            @if($m->is_outbound && ! in_array($m->type, ['call', 'missed_call'], true))
                <i class="{{ $m->status_icon }}" data-status="{{ $m->id }}"></i>
            @endif
        </p>
    </div>
</div>
@endif
