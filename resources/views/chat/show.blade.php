@extends('layouts.app')
@section('title', 'Chat dengan '.$other->name.' - Gawean')

@section('content')
<div class="wrap py-6">
    <div class="crumbs mb-3"><a href="{{ route('home') }}">Beranda</a><i class="bi bi-chevron-right text-xs"></i><a href="{{ route('chat.index') }}">Chat</a><i class="bi bi-chevron-right text-xs"></i><span class="cur">{{ $other->name }}</span></div>

    <div class="card mx-auto flex h-[calc(100vh-15rem)] min-h-[460px] max-w-3xl flex-col overflow-hidden">
        <div class="flex items-center gap-3 border-b border-line bg-white px-4 py-3">
            <a href="{{ route('chat.index') }}" class="icon-btn" aria-label="Kembali ke daftar chat"><i class="bi bi-arrow-left text-lg"></i></a>
            <x-avatar :user="$other" :size="42" />
            <div class="min-w-0">
                @if($other->is_freelancer)
                    <a href="{{ route('freelancers.show', $other) }}" class="block truncate font-head font-bold hover:text-g700 hover:underline">{{ $other->name }}</a>
                @else
                    <a href="{{ route('clients.show', $other) }}" class="block truncate font-head font-bold hover:text-g700 hover:underline">{{ $other->name }}</a>
                @endif
                <div class="text-xs text-mute">{{ $other->is_freelancer ? 'Freelancer' : 'Pembeli' }}</div>
            </div>
        </div>

        <div id="chatBody" aria-live="polite" class="flex flex-1 flex-col gap-2.5 overflow-y-auto bg-mist/50 p-4">
            <div id="chatEmpty" class="m-auto text-center text-sm text-mute">Belum ada pesan. Sapa {{ $other->name }} duluan!</div>
        </div>

        <form id="chatForm" method="POST" action="{{ route('chat.send', $conversation) }}" class="flex items-end gap-2 border-t border-line bg-white p-3">
            @csrf
            <textarea name="body" id="chatInput" rows="1" maxlength="2000" class="field max-h-36 min-h-[44px] flex-1 resize-none" placeholder="Tulis pesan..." aria-label="Pesan" required></textarea>
            <button type="submit" id="chatSend" class="btn btn-primary w-12 shrink-0 px-0"><i class="bi bi-send-fill"></i><span class="sr-only">Kirim</span></button>
        </form>
        <div class="bg-white px-4 pb-2 text-xs text-mute">Enter untuk kirim, Shift+Enter untuk baris baru.</div>
        <div id="chatError" role="alert" hidden class="bg-white px-4 pb-2 text-xs font-medium text-bad"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var cfg = {
        pollUrl: @json(route('chat.poll', $conversation)),
        sendUrl: @json(route('chat.send', $conversation)),
        csrf: @json(csrf_token()),
        initial: @json($initialMessages),
        interval: 3000
    };

    var body = document.getElementById('chatBody');
    var empty = document.getElementById('chatEmpty');
    var form = document.getElementById('chatForm');
    var input = document.getElementById('chatInput');
    var sendBtn = document.getElementById('chatSend');
    var errBox = document.getElementById('chatError');

    var seen = {};
    var lastId = 0;
    var polling = false;
    var stopped = false;

    // Pesan dirender dengan textContent (BUKAN innerHTML) supaya isi pesan tidak pernah dianggap HTML/script (anti-XSS).
    function render(m) {
        if (seen[m.id]) return;
        seen[m.id] = true;
        if (m.id > lastId) lastId = m.id;
        if (empty) { empty.remove(); empty = null; }

        var el = document.createElement('div');
        el.className = 'msg ' + (m.mine ? 'me' : 'them');
        var text = document.createElement('span');
        text.textContent = m.body;
        var time = document.createElement('span');
        time.className = 't';
        time.textContent = m.time;
        el.appendChild(text);
        el.appendChild(time);
        body.appendChild(el);
    }

    function renderAll(list, forceScroll) {
        if (!list.length) return;
        var nearBottom = body.scrollHeight - body.scrollTop - body.clientHeight < 80;
        var hasMine = false;
        list.forEach(function (m) { render(m); if (m.mine) hasMine = true; });
        if (forceScroll || nearBottom || hasMine) body.scrollTop = body.scrollHeight;
    }

    function showError(msg) {
        errBox.textContent = msg || '';
        errBox.hidden = !msg;
    }

    function poll() {
        if (polling || stopped || document.hidden) return;
        polling = true;
        fetch(cfg.pollUrl + '?after=' + lastId, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) {
            if (r.status === 401 || r.status === 403 || r.status === 404) { stopped = true; return null; }
            return r.ok ? r.json() : null;
        }).then(function (d) {
            if (!d) return;
            renderAll(d.messages, false);
            if (window.gaweanSetBadge) window.gaweanSetBadge('messages', d.unread_total);
        }).catch(function () {}).then(function () { polling = false; });
    }

    function send() {
        var text = input.value.trim();
        if (!text) return;
        showError('');
        sendBtn.disabled = true;

        fetch(cfg.sendUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: JSON.stringify({ body: text })
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (d) { return { status: r.status, data: d }; });
        }).then(function (res) {
            if (res.status === 201) {
                renderAll([res.data.message], true);
                if (window.gaweanChat && window.gaweanChat.onSent) window.gaweanChat.onSent(res.data.message.id);
                input.value = '';
                input.style.height = '';
            } else if (res.status === 422) {
                showError((res.data.errors && res.data.errors.body && res.data.errors.body[0]) || 'Pesan tidak valid.');
            } else if (res.status === 429) {
                showError('Terlalu cepat mengirim pesan. Tunggu sebentar lalu coba lagi.');
            } else {
                showError('Pesan gagal dikirim. Coba lagi.');
            }
        }).catch(function () {
            showError('Koneksi bermasalah. Pesan belum terkirim.');
        }).then(function () {
            sendBtn.disabled = false;
            input.focus();
        });
    }

    form.addEventListener('submit', function (e) { e.preventDefault(); send(); });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); }
    });
    input.addEventListener('input', function () {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 140) + 'px';
    });
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });

    renderAll(cfg.initial, true);
    var timer = setInterval(poll, cfg.interval);

    // Dipakai oleh modul Firebase di bawah
    window.gaweanChat = {
        poll: poll,
        getLastId: function () { return lastId; },
        slowDown: function () { clearInterval(timer); timer = setInterval(poll, 15000); }, // polling jadi cadangan saja
        onSent: null
    };
})();
</script>
<script type="module">
    // Realtime lewat Firebase: tarik pesan baru dari Laravel begitu ada sinyal, tanpa menunggu polling.
    // Kalau Firebase tidak aktif / ditolak rules, chat tetap jalan lewat polling 3 detik.
    const fb = window.gaweanFirebase;
    const chat = window.gaweanChat;
    if (fb && chat) {
        const meId = {{ (int) auth()->id() }};
        const convRef = fb.doc(fb.db, 'chatSignals', 'c_' + {{ (int) $conversation->id }});
        const otherRef = fb.doc(fb.db, 'userSignals', 'u_' + {{ (int) $other->id }});
        let slowed = false;

        fb.onSnapshot(convRef, function (snap) {
            if (!snap.metadata.fromCache && !slowed) { slowed = true; chat.slowDown(); }
            const d = snap.data();
            if (d && d.senderId !== meId && d.lastMessageId > chat.getLastId()) chat.poll();
        }, function (err) {
            console.warn('Firebase realtime tidak aktif, chat memakai polling:', err.code);
        });

        chat.onSent = function (messageId) {
            const payload = { lastMessageId: messageId, senderId: meId, ts: fb.serverTimestamp() };
            fb.setDoc(convRef, payload).catch(function () {});
            fb.setDoc(otherRef, payload).catch(function () {});
        };
    }
</script>
@endpush
