{{-- $users: hasil User::topSellers() (punya ->rank dan ->completed_orders_count). Tidak menampilkan pendapatan. --}}
<ul class="divide-y divide-line/70">
    @foreach($users as $u)
        <li class="flex items-center gap-4 py-3">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-bold {{ $u->rank <= 3 ? 'bg-g700 text-white' : 'bg-mist text-mute ring-1 ring-line' }}" title="Peringkat {{ $u->rank }}">{{ $u->rank }}</span>
            <x-avatar :user="$u" :size="44" />
            <div class="min-w-0 flex-1">
                <a href="{{ route('freelancers.show', $u) }}" class="block truncate font-semibold hover:text-g700 hover:underline">{{ $u->name }}</a>
                @if($u->campus)<div class="truncate text-sm text-mute">{{ $u->campus }}</div>@endif
            </div>
            <div class="text-right">
                <strong class="block font-head text-lg leading-tight">{{ $u->completed_orders_count }}</strong>
                <small class="text-xs text-mute">pesanan selesai</small>
            </div>
        </li>
    @endforeach
</ul>
