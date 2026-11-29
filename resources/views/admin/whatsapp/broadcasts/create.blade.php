@extends('admin.layouts.app')
@section('page-title', 'New broadcast')

@section('content')
<div class="mx-auto max-w-3xl">

    <div class="mb-5 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-slate-400">WhatsApp</p>
            <h1 class="text-2xl font-bold leading-tight text-brandNavy">New broadcast</h1>
        </div>
        <a href="{{ route('admin.whatsapp.broadcasts.index') }}" class="btn-outline btn-sm">Back</a>
    </div>

    @if($errors->any())
        <div class="alert-danger mb-4">
            <ul class="list-disc space-y-0.5 pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="post" action="{{ route('admin.whatsapp.broadcasts.store') }}" class="card-p">
        @csrf

        <div class="mb-4">
            <label class="label" for="name">Name</label>
            <input id="name" name="name" class="input" required value="{{ old('name', $defaults['name']) }}">
        </div>

        <div class="mb-4">
            <label class="label" for="keywords">Who gets it — words the customer wrote</label>
            <input id="keywords" name="keywords" class="input" required value="{{ old('keywords', $defaults['keywords']) }}">
            <p class="help">Comma separated. Every chat where the customer's own message contains one of these words is on the list.
                Nothing is sent when you save — you see the list first.</p>
        </div>

        @include('admin.whatsapp.broadcasts.partials.message-fields', ['a' => old('body_a', $defaults['body_a']), 'b' => old('body_b', $defaults['body_b'])])

        <button class="btn-teal"><i class="fa-solid fa-list-check"></i> Build the list</button>
    </form>
</div>
@endsection
