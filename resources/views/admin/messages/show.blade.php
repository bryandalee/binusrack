@extends('layouts.admin')

@section('title', 'Pesan dari '.$message->name)

@section('content')
    <a href="{{ route('admin.messages.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="arrow-left" class="size-4" /> Pesan masuk</a>
    <article class="card mt-4 max-w-3xl p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="chip bg-primary-50 text-primary-700">{{ $message->subject }}</span>
                <h2 class="mt-3 text-xl font-bold text-ink-900">{{ $message->name }}</h2>
                <p class="text-sm text-slate-500">{{ $message->email }}{{ $message->phone ? ' · '.$message->phone : '' }}{{ $message->company ? ' · '.$message->company : '' }}</p>
            </div>
            <time class="text-sm text-slate-500">{{ $message->created_at->translatedFormat('d M Y, H:i') }}</time>
        </div>
        <p class="mt-6 rounded-2xl bg-slate-50 p-5 leading-relaxed whitespace-pre-line text-slate-700">{{ $message->message }}</p>
        <div class="mt-6 flex flex-wrap gap-2">
            <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}" class="btn btn-primary"><x-icon name="envelope" class="size-4" /> Balas via Email</a>
            <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" onsubmit="return confirm('Hapus pesan ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline text-rose-600"><x-icon name="trash" class="size-4" /> Hapus</button>
            </form>
        </div>
    </article>
@endsection
