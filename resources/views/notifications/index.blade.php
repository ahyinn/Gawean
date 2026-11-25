@extends('layouts.app')
@section('title', 'Notifikasi - Gawean')

@section('content')
@php $unread = auth()->user()->unreadNotifications()->count(); @endphp
<div class="wrap py-8">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">Notifikasi</span></div>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1>Notifikasi</h1>
            <p class="mt-1 text-mute">Kabar terbaru soal pesanan dan pembayaranmu.</p>
        </div>
        @if($unread > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button class="btn btn-outline btn-sm"><i class="bi bi-check2-all"></i> Tandai semua dibaca</button>
            </form>
        @endif
    </div>

    <div class="card mt-8 max-w-3xl overflow-hidden">
        @forelse($notifications as $n)
            @php $icon = preg_match('/^bi-[a-z0-9-]+$/', (string) ($n->data['icon'] ?? '')) ? $n->data['icon'] : 'bi-bell'; @endphp
            <a href="{{ route('notifications.open', $n->id) }}" class="flex items-start gap-4 border-b border-line/70 p-4 transition last:border-b-0 hover:bg-g100/60 {{ $n->read_at ? '' : 'bg-g100/50' }}">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $n->read_at ? 'bg-mist text-mute' : 'bg-g700 text-white' }}"><i class="bi {{ $icon }} text-lg"></i></span>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold {{ $n->read_at ? '' : 'text-g800' }}">{{ $n->data['title'] ?? 'Notifikasi' }}</div>
                    <div class="break-words text-sm text-mute">{{ $n->data['message'] ?? '' }}</div>
                </div>
                <span class="shrink-0 whitespace-nowrap text-xs text-mute" title="{{ \App\Support\Waktu::lengkap($n->created_at) }}">{{ \App\Support\Waktu::relatif($n->created_at) }}</span>
                @unless($n->read_at)<span class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full bg-g600" title="Belum dibaca"></span>@endunless
            </a>
        @empty
            <div class="p-12 text-center">
                <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-g100 text-2xl text-g700"><i class="bi bi-bell"></i></span>
                <h3>Belum ada notifikasi</h3>
                <p class="mx-auto mt-1 max-w-md text-mute">Notifikasi muncul saat ada pesanan baru, pembayaran diverifikasi, atau status pesanan berubah.</p>
            </div>
        @endforelse
    </div>
    <div class="mt-8 max-w-3xl">{{ $notifications->links() }}</div>
</div>
@endsection
