{{-- Bintang rating statis. <x-stars :value="4" /> --}}
@props(['value' => 0, 'size' => 'text-sm'])
<span class="inline-flex gap-0.5 {{ $size }}" role="img" aria-label="Rating {{ $value }} dari 5">
    @for($i = 1; $i <= 5; $i++)
        <i class="bi {{ $i <= $value ? 'bi-star-fill text-star' : 'bi-star text-slate-300' }}"></i>
    @endfor
</span>
