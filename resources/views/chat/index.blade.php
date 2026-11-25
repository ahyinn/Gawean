@extends('layouts.app')
@section('title', 'Chat - Gawean')

@section('content')
@php $me = auth()->user(); @endphp
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Chat</span></div>
    <h1>Chat</h1>
    <p class="mt-1 text-mute">Percakapanmu dengan freelancer dan pembeli.</p>

    <div class="card mt-8 max-w-3xl overflow-hidden">
        @forelse($conversations as $c)
            @php $other = $c->otherUser($me); $last = $c->latestMessage; @endphp
            <a href="{{ route('chat.show', $c) }}" class="flex items-center gap-4 border-b border-line/70 p-4 transition last:border-b-0 hover:bg-g100/60 {{ $c->unread_count > 0 ? 'bg-g100/40' : '' }}">
                <x-avatar :user="$other" :size="52" />
                <div class="min-w-0 flex-1">
                    <div class="truncate font-head font-bold {{ $c->unread_count > 0 ? 'text-g800' : '' }}">{{ $other->name }}</div>
                    <div class="truncate text-sm {{ $c->unread_count > 0 ? 'font-semibold text-ink' : 'text-mute' }}">
                        @if($last)@if($last->sender_id === $me->id)Kamu: @endif{{ \Illuminate\Support\Str::limit($last->body, 80) }}@else Belum ada pesan @endif
                    </div>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-1.5">
                    <span class="text-xs text-mute">{{ \App\Support\Waktu::chat($last?->created_at ?? $c->created_at) }}</span>
                    @if($c->unread_count > 0)
                        <span class="grid h-5 min-w-5 place-items-center rounded-full bg-g700 px-1.5 text-xs font-bold text-white">{{ $c->unread_count }}</span>
                    @endif
                </div>
            </a>
        @empty
            <div class="p-12 text-center">
                <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-g100 text-2xl text-g700"><i class="bi bi-chat-dots"></i></span>
                <h3>Belum ada percakapan</h3>
                <p class="mx-auto mt-1 max-w-md text-mute">Mulai chat dari halaman detail jasa, profil freelancer, atau daftar pesananmu.</p>
                <a href="{{ route('home') }}" class="btn btn-primary mt-5">Jelajah jasa</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
