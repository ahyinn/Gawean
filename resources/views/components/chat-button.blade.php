{{-- Tombol "Chat": POST /chat/mulai/{user}. Hanya tampil kalau aturan chat mengizinkan
     (ke freelancer, atau ke pembeli dari jasa sendiri). Tamu diarahkan ke halaman login. --}}
@props(['target', 'label' => 'Chat', 'class' => 'btn btn-outline'])
@auth
    @if(auth()->user()->canStartChatWith($target))
        <form method="POST" action="{{ route('chat.start', $target) }}" class="inline-block">
            @csrf
            <button type="submit" class="{{ $class }}"><i class="bi bi-chat-dots"></i> {{ $label }}</button>
        </form>
    @endif
@else
    <a href="{{ route('login') }}" class="{{ $class }}"><i class="bi bi-chat-dots"></i> {{ $label }}</a>
@endauth
