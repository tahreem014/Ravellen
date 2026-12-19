@props(['media' => null, 'fallback' => null, 'alt' => ''])
@php
    // photos and videos in the order the admin uploaded them; a row with a missing file is skipped
    $items = collect($media ?? [])->map(function ($m) {
        if ($m->image_url) return ['type' => 'image', 'url' => $m->image_url];
        if ($m->video_url) return ['type' => 'video', 'url' => $m->video_url];
        return null;
    })->filter()->values();
    $multi = $items->count() > 1;
@endphp

@if ($items->isEmpty())
    <img src="{{ $fallback }}" alt="{{ $alt }}" class="product-img h-100">
@elseif (! $multi && $items[0]['type'] === 'image')
    <img src="{{ $items[0]['url'] }}" alt="{{ $alt }}" class="product-img h-100">
@else
    <div class="pg" data-pg>
        <div class="pg-track" data-pg-track>
            @foreach ($items as $item)
                <div class="pg-slide">
                    @if ($item['type'] === 'image')
                        <img src="{{ $item['url'] }}" alt="{{ $alt }}" class="product-img" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                    @else
                        <video class="pg-video" controls playsinline preload="metadata">
                            <source src="{{ $item['url'] }}">
                        </video>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($multi)
            <button type="button" class="pg-arrow pg-prev" data-pg-prev aria-label="Previous">&#10094;</button>
            <button type="button" class="pg-arrow pg-next" data-pg-next aria-label="Next">&#10095;</button>
            <div class="pg-dots">
                @foreach ($items as $item)
                    <span class="pg-dot {{ $loop->first ? 'active' : '' }}"></span>
                @endforeach
            </div>
        @endif
    </div>
@endif

@once
<style>
    .pg { position: relative; width: 100%; height: 100%; min-height: 18rem; }
    .pg-track { display: flex; height: 100%; min-height: 18rem; overflow-x: auto; scroll-snap-type: x mandatory;
        scroll-behavior: smooth; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
    .pg-track::-webkit-scrollbar { display: none; }
    .pg-slide { position: relative; flex: 0 0 100%; min-height: 18rem; scroll-snap-align: center; background: #fff; }
    .pg-slide .product-img { height: 100%; }
    .pg-video { width: 100%; height: 100%; min-height: 18rem; object-fit: contain; background: #000; display: block; }
    .pg-arrow { position: absolute; top: 50%; transform: translateY(-50%); z-index: 3; width: 2.2rem; height: 2.2rem;
        border: 0; border-radius: 50%; background: rgba(255,255,255,.92); color: #6b21a8; font-size: .95rem;
        box-shadow: 0 2px 8px rgba(0,0,0,.25); cursor: pointer; display: flex; align-items: center; justify-content: center; }
    .pg-arrow:hover { background: #fff; }
    .pg-prev { left: .5rem; } .pg-next { right: .5rem; }
    .pg-dots { position: absolute; left: 0; right: 0; bottom: .5rem; z-index: 3; display: flex; justify-content: center; gap: .35rem; pointer-events: none; }
    .pg-dot { width: .5rem; height: .5rem; border-radius: 50%; background: rgba(255,255,255,.75); box-shadow: 0 0 3px rgba(0,0,0,.4); }
    .pg-dot.active { background: #a855f7; }
</style>
<script>
(function () {
    function go(gallery, dir) {
        var t = gallery.querySelector('[data-pg-track]');
        t.scrollBy({ left: dir * t.clientWidth, behavior: 'smooth' });
    }
    document.addEventListener('click', function (e) {
        var prev = e.target.closest('[data-pg-prev]'), next = e.target.closest('[data-pg-next]');
        if (prev || next) go((prev || next).closest('[data-pg]'), prev ? -1 : 1);
    });
    // scroll does not bubble: listen in the capture phase, keep the dots in step and stop a video that was swiped away
    document.addEventListener('scroll', function (e) {
        var t = e.target;
        if (!t || !t.matches || !t.matches('[data-pg-track]')) return;
        var i = Math.round(t.scrollLeft / Math.max(t.clientWidth, 1));
        t.parentElement.querySelectorAll('.pg-dot').forEach(function (d, n) { d.classList.toggle('active', n === i); });
        t.querySelectorAll('video').forEach(function (v, n) {
            if (v.closest('.pg-slide') !== t.children[i]) v.pause();
        });
    }, true);
})();
</script>
@endonce
