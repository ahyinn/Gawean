{{-- Avatar: foto kalau ada, kalau tidak inisial. Pemakaian: <x-avatar :user="$user" :size="44" />
     Inisial selalu dirender di bawah foto, jadi kalau file foto gagal dimuat tetap terlihat inisial. --}}
@props(['user', 'size' => 40])
<span {{ $attributes->merge(['class' => 'ava', 'style' => 'width:'.$size.'px;height:'.$size.'px;font-size:'.round($size * 0.38, 1).'px']) }}>
    {{ $user->initials }}
    @if($user->avatar_url)
        <img src="{{ $user->avatar_url }}" alt="" loading="lazy" onerror="this.remove()">
    @endif
    {{ $slot }}
</span>
