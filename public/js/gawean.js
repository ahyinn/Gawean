/* Gawean UI: JavaScript ringan tanpa dependensi. Semua fitur aktif lewat atribut data-*. */
(function () {
    'use strict';

    function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    /* Dropdown: <div data-dropdown><button data-dropdown-btn>..</button><div data-dropdown-panel hidden>..</div></div> */
    function closeDropdowns(except) {
        $$('[data-dropdown]').forEach(function (d) {
            if (d === except) return;
            var p = d.querySelector('[data-dropdown-panel]');
            var b = d.querySelector('[data-dropdown-btn]');
            if (p) p.hidden = true;
            if (b) b.setAttribute('aria-expanded', 'false');
        });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-dropdown-btn]');
        if (btn) {
            var box = btn.closest('[data-dropdown]');
            var panel = box.querySelector('[data-dropdown-panel]');
            var open = panel.hidden;
            closeDropdowns(box);
            panel.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            return;
        }
        if (!e.target.closest('[data-dropdown-panel]')) closeDropdowns(null);
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDropdowns(null); });

    /* Menu mobile */
    var menuBtn = document.getElementById('menuBtn');
    var mobileMenu = document.getElementById('mobileMenu');
    if (menuBtn && mobileMenu) {
        menuBtn.addEventListener('click', function () {
            mobileMenu.hidden = !mobileMenu.hidden;
            menuBtn.setAttribute('aria-expanded', mobileMenu.hidden ? 'false' : 'true');
        });
    }

    /* Carousel: <div data-carousel><button data-prev>..<div class="track">..<button data-next> */
    $$('[data-carousel]').forEach(function (box) {
        var track = box.querySelector('.track');
        var prev = box.querySelector('[data-prev]');
        var next = box.querySelector('[data-next]');
        if (!track) return;
        function update() {
            var max = track.scrollWidth - track.clientWidth;
            if (prev) prev.disabled = track.scrollLeft < 2;
            if (next) next.disabled = track.scrollLeft > max - 2;
        }
        if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -track.clientWidth * 0.8, behavior: 'smooth' }); });
        if (next) next.addEventListener('click', function () { track.scrollBy({ left: track.clientWidth * 0.8, behavior: 'smooth' }); });
        track.addEventListener('scroll', update);
        window.addEventListener('resize', update);
        update();
    });

    /* Tombol mata password */
    $$('[data-toggle-pass]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.parentElement.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            var i = btn.querySelector('i');
            if (i) i.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });

    /* Kolom pencarian di header muncul saat kolom pencarian hero keluar layar (seperti Fiverr) */
    var hero = document.getElementById('heroSearch');
    var headSearch = document.querySelector('[data-search-reveal]');
    if (hero && headSearch && 'IntersectionObserver' in window) {
        headSearch.classList.add('md:invisible');
        new IntersectionObserver(function (entries) {
            headSearch.classList.toggle('md:invisible', entries[0].isIntersecting);
        }, { threshold: 0 }).observe(hero);
    }

    /* Tab: <div data-tabs><button data-tab-btn="a">..<div data-tab-panel="a"> */
    $$('[data-tabs]').forEach(function (box) {
        var btns = $$('[data-tab-btn]', box);
        var panels = $$('[data-tab-panel]', box);
        function show(id) {
            btns.forEach(function (b) {
                var on = b.getAttribute('data-tab-btn') === id;
                b.classList.toggle('border-g700', on);
                b.classList.toggle('text-g800', on);
                b.classList.toggle('border-transparent', !on);
                b.classList.toggle('text-mute', !on);
                b.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            panels.forEach(function (p) { p.hidden = p.getAttribute('data-tab-panel') !== id; });
        }
        btns.forEach(function (b) { b.addEventListener('click', function () { show(b.getAttribute('data-tab-btn')); }); });
        var start = (location.hash || '').replace('#', '');
        var ids = btns.map(function (b) { return b.getAttribute('data-tab-btn'); });
        show(ids.indexOf(start) > -1 ? start : (box.getAttribute('data-tabs') || ids[0]));
    });
    $$('[data-tab-goto]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            var id = a.getAttribute('data-tab-goto');
            var btn = document.querySelector('[data-tab-btn="' + id + '"]');
            if (btn) { e.preventDefault(); btn.click(); btn.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
        });
    });

    /* Dropzone: <div data-drop><input type="file"><span data-drop-name>..<img data-drop-preview> */
    $$('[data-drop]').forEach(function (box) {
        var input = box.querySelector('input[type=file]');
        var label = box.querySelector('[data-drop-name]');
        var img = box.querySelector('[data-drop-preview]');
        if (!input) return;
        function sync() {
            var f = input.files && input.files[0];
            if (label) label.textContent = f ? f.name + ' (' + (f.size / 1024 / 1024).toFixed(2) + ' MB)' : '';
            if (img) {
                if (f && f.type.indexOf('image/') === 0) { img.src = URL.createObjectURL(f); img.hidden = false; }
                else { img.hidden = true; }
            }
        }
        input.addEventListener('change', sync);
        ['dragenter', 'dragover'].forEach(function (ev) {
            box.addEventListener(ev, function (e) { e.preventDefault(); box.classList.add('is-over'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            box.addEventListener(ev, function (e) { e.preventDefault(); box.classList.remove('is-over'); });
        });
        box.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; sync(); }
        });
    });

    /* Tombol aktif hanya kalau minimal satu checkbox dicentang */
    $$('[data-require-one]').forEach(function (form) {
        var boxes = $$('input[type=checkbox]', form);
        var submit = form.querySelector('[data-require-submit]');
        function sync() { if (submit) submit.disabled = !boxes.some(function (b) { return b.checked; }); }
        boxes.forEach(function (b) { b.addEventListener('change', sync); });
        sync();
    });

    /* Wizard bertahap: <form data-wizard><section data-step>.. [data-next] [data-prev] [data-progress] */
    $$('[data-wizard]').forEach(function (form) {
        var steps = $$('[data-step]', form);
        var bar = form.querySelector('[data-progress]');
        var label = form.querySelector('[data-step-label]');
        var i = 0;
        var first = steps.findIndex(function (s) { return s.querySelector('.is-invalid'); });
        if (first > -1) i = first;
        function show() {
            steps.forEach(function (s, n) { s.hidden = n !== i; });
            if (bar) bar.style.width = Math.round(((i + 1) / steps.length) * 100) + '%';
            if (label) label.textContent = 'Langkah ' + (i + 1) + ' dari ' + steps.length;
            $$('[data-prev]', form).forEach(function (b) { b.hidden = i === 0; });
            $$('[data-next]', form).forEach(function (b) { b.hidden = i === steps.length - 1; });
            $$('[data-finish]', form).forEach(function (b) { b.hidden = i !== steps.length - 1; });
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        $$('[data-next]', form).forEach(function (b) { b.addEventListener('click', function () { if (i < steps.length - 1) { i++; show(); } }); });
        $$('[data-prev]', form).forEach(function (b) { b.addEventListener('click', function () { if (i > 0) { i--; show(); } }); });
        show();
    });

    /* Salin tautan halaman */
    $$('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = location.href.split('#')[0];
            var done = function () {
                var span = btn.querySelector('[data-copy-label]');
                if (span) { var old = span.textContent; span.textContent = 'Tautan disalin'; setTimeout(function () { span.textContent = old; }, 1800); }
            };
            if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(done).catch(function () {}); }
            else { var t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (e) {} t.remove(); }
        });
    });

    /* Tutup banner flash */
    $$('[data-flash-close]').forEach(function (b) {
        b.addEventListener('click', function () { var f = b.closest('[data-flash]'); if (f) f.remove(); });
    });

    /* Minta revisi: tombol [data-revision-toggle="id-form"] membuka/menutup form catatan */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-revision-toggle]');
        if (!btn) return;
        var form = document.getElementById(btn.getAttribute('data-revision-toggle'));
        if (!form) return;
        form.hidden = !form.hidden;
        $$('[data-revision-toggle="' + form.id + '"]').forEach(function (b) { b.setAttribute('aria-expanded', form.hidden ? 'false' : 'true'); });
        if (!form.hidden) { var t = form.querySelector('textarea'); if (t) t.focus(); }
    });

    /* Upload banyak file: <form data-multi-upload> .. <div data-multi-drop><input type=file multiple data-multi-input></div> <ul data-multi-list> */
    $$('[data-multi-upload]').forEach(function (form) {
        var input = form.querySelector('[data-multi-input]');
        var drop = form.querySelector('[data-multi-drop]');
        var list = form.querySelector('[data-multi-list]');
        if (!input || !list) return;
        function fmt(n) { return n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }
        function render() {
            list.innerHTML = '';
            var files = Array.prototype.slice.call(input.files || []);
            list.hidden = files.length === 0;
            files.forEach(function (f) {
                var li = document.createElement('li');
                li.className = 'flex items-center gap-3 rounded-lg border border-line bg-white p-3 text-sm';
                var icon = document.createElement('i'); icon.className = 'bi bi-file-earmark-check text-xl text-g700';
                var name = document.createElement('span'); name.className = 'min-w-0 flex-1 truncate font-medium'; name.textContent = f.name;
                var size = document.createElement('span'); size.className = 'shrink-0 text-xs text-mute'; size.textContent = fmt(f.size);
                li.appendChild(icon); li.appendChild(name); li.appendChild(size);
                list.appendChild(li);
            });
        }
        input.addEventListener('change', render);
        if (drop) {
            ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
            ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
            drop.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; render(); }
            });
        }
    });

    /* Slide kategori beranda: <div data-hero-slider> [data-slide] .. [data-dot] [data-prev] [data-next] */
    $$('[data-hero-slider]').forEach(function (box) {
        var slides = $$('[data-slide]', box);
        var dots = $$('[data-dot]', box);
        if (slides.length < 2) return;
        var i = 0, timer = null;
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        function show(n) {
            i = (n + slides.length) % slides.length;
            slides.forEach(function (s, k) {
                var on = k === i;
                s.classList.toggle('is-active', on);
                if (on) { s.removeAttribute('aria-hidden'); s.removeAttribute('tabindex'); }
                else { s.setAttribute('aria-hidden', 'true'); s.setAttribute('tabindex', '-1'); }
            });
            dots.forEach(function (d, k) { d.classList.toggle('is-active', k === i); });
        }
        function stop() { if (timer) { clearInterval(timer); timer = null; } }
        function start() { if (reduce || timer) return; timer = setInterval(function () { show(i + 1); }, 5000); }
        var prev = box.querySelector('[data-prev]'), next = box.querySelector('[data-next]');
        if (prev) prev.addEventListener('click', function () { show(i - 1); stop(); start(); });
        if (next) next.addEventListener('click', function () { show(i + 1); stop(); start(); });
        dots.forEach(function (d, k) { d.addEventListener('click', function () { show(k); stop(); start(); }); });
        box.addEventListener('mouseenter', stop);
        box.addEventListener('mouseleave', start);
        box.addEventListener('focusin', stop);
        box.addEventListener('focusout', start);
        box.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') { show(i - 1); }
            else if (e.key === 'ArrowRight') { show(i + 1); }
        });
        /* Geser di layar sentuh */
        var x0 = null;
        box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; stop(); }, { passive: true });
        box.addEventListener('touchend', function (e) {
            if (x0 !== null) {
                var dx = e.changedTouches[0].clientX - x0;
                if (Math.abs(dx) > 40) show(dx < 0 ? i + 1 : i - 1);
            }
            x0 = null; start();
        });
        document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
        start();
    });
})();
