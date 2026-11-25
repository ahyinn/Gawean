@extends('admin.layout')
@section('title', 'Pengguna')

@section('content')
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @foreach($users as $user)
                    <tr>
                        <td><div class="flex items-center gap-3"><x-avatar :user="$user" :size="32" /><span class="font-medium">{{ $user->name }}</span></div></td>
                        <td class="text-mute">{{ $user->email }}</td>
                        <td>
                            @if($user->is_freelancer)<span class="pill pill-ok">Freelancer</span>@endif
                            @if($user->is_client)<span class="pill pill-info">Client</span>@endif
                            @if(! $user->is_freelancer && ! $user->is_client)<span class="pill pill-mute">Belum dipilih</span>@endif
                        </td>
                        <td class="text-right">
                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-6">{{ $users->links() }}</div>
@endsection
