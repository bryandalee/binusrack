@extends('layouts.admin')

@section('title', 'Pesan Masuk')

@section('content')
    <div class="card divide-y divide-slate-100 overflow-hidden">
        @forelse ($messages as $message)
            <a href="{{ route('admin.messages.show', $message) }}" @class(['flex gap-4 p-5 transition hover:bg-slate-50', 'bg-primary-50/40' => $message->isUnread()])>
                <span @class(['mt-2 size-2 shrink-0 rounded-full', 'bg-primary-600' => $message->isUnread(), 'bg-transparent' => ! $message->isUnread()])></span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p @class(['text-ink-900', 'font-bold' => $message->isUnread(), 'font-medium' => ! $message->isUnread()])>{{ $message->name }} <span class="font-normal text-slate-500">{{ $message->company ? '· '.$message->company : '' }}</span></p>
                        <time class="text-xs text-slate-500">{{ $message->created_at->diffForHumans() }}</time>
                    </div>
                    <p class="mt-0.5 text-sm"><span class="chip bg-slate-100 py-0.5 text-slate-600">{{ $message->subject }}</span></p>
                    <p class="mt-1 line-clamp-1 text-sm text-slate-500">{{ $message->message }}</p>
                </div>
            </a>
        @empty
            <div class="flex flex-col items-center py-16 text-center text-slate-500"><x-icon name="inbox" class="size-10" /><p class="mt-3">Belum ada pesan masuk.</p></div>
        @endforelse
    </div>
    <div class="mt-6">{{ $messages->links('partials.pagination') }}</div>
@endsection
