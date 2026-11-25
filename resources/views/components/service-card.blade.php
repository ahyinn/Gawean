{{-- Kartu jasa gaya marketplace. Seluruh kartu = link ke detail (stretched link pada judul);
     nama freelancer adalah link terpisah di atasnya (z-index), jadi tidak ada <a> bersarang. --}}
@props(['service'])
@php $f = $service->user; @endphp
<article class="fv-card">
    <div class="fv-card-img">
        @if($service->image)
            <img src="{{ asset('storage/'.$service->image) }}" alt="" loading="lazy">
        @else
            <div class="fv-card-ph"><i class="bi {{ $service->category->icon }}"></i></div>
        @endif
        <span class="fv-pricetag">Rp {{ number_format($service->price, 0, ',', '.') }}</span>
    </div>
    <div class="fv-card-by">
        <x-avatar :user="$f" :size="30" class="fv-ava" />
        <a href="{{ route('freelancers.show', $f) }}">{{ $f->name }}</a>
        <span class="fv-tag">{{ $service->category->name }}</span>
    </div>
    <h3><a href="{{ route('services.show', $service) }}">{{ $service->title }}</a></h3>
    <div class="fv-rate">
        @if($f->rating !== null)
            <i class="bi bi-star-fill"></i><strong>{{ number_format($f->rating, 1) }}</strong><span class="fv-mute">({{ $f->reviews_total }})</span>
        @else
            <span class="fv-mute">Belum ada ulasan</span>
        @endif
    </div>
    </article>
