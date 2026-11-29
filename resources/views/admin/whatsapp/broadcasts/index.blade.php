@extends('admin.layouts.app')
@section('page-title', 'WhatsApp broadcasts')

@section('content')
<div class="mx-auto max-w-3xl">

    <div class="mb-5 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">WhatsApp</p>
            <h1 class="text-2xl font-bold leading-tight text-brandNavy">Broadcasts</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.whatsapp.index') }}" class="btn-outline btn-sm"><i class="fa-solid fa-inbox"></i> Inbox</a>
            <a href="{{ route('admin.whatsapp.broadcasts.create') }}" class="btn-teal btn-sm"><i class="fa-solid fa-plus"></i> New broadcast</a>
        </div>
    </div>

    <p class="mb-5 text-sm text-slate-500">
        One message to people who already chatted with us, sent slowly (a few a day, only in sending hours)
        so the number is not flagged for bulk messaging.
    </p>

    @forelse($broadcasts as $b)
        <a href="{{ route('admin.whatsapp.broadcasts.show', $b) }}" class="card-p mb-3 block hover:border-brandTeal">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="font-bold text-brandNavy">{{ $b->name }}</p>
                    <p class="text-xs text-slate-500">Created {{ $b->created_at->format('d M Y') }} · {{ $b->recipients_count }} on list</p>
                </div>
                <div class="text-right">
                    <span @class([
                        'badge-green' => $b->status === 'running',
                        'badge-amber' => $b->status === 'paused',
                        'badge-slate' => in_array($b->status, ['draft', 'done'], true),
                    ])>{{ ucfirst($b->status) }}</span>
                    <p class="mt-1 text-xs text-slate-500">{{ $b->sent_count }} sent · {{ $b->pending_count }} to go</p>
                </div>
            </div>
        </a>
    @empty
        <div class="card-p text-sm text-slate-500">No broadcasts yet.</div>
    @endforelse
</div>
@endsection
