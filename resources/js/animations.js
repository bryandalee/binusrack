import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { DrawSVGPlugin } from 'gsap/DrawSVGPlugin';
import { SplitText } from 'gsap/SplitText';
import { ScrambleTextPlugin } from 'gsap/ScrambleTextPlugin';
import { MotionPathPlugin } from 'gsap/MotionPathPlugin';

gsap.registerPlugin(ScrollTrigger, DrawSVGPlugin, SplitText, ScrambleTextPlugin, MotionPathPlugin);

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
const fmt = (n, d = 0) => Number(n).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
const reduce = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Animasi masuk untuk elemen DOM. Memakai fromTo dengan nilai akhir eksplisit
 * (bukan from) karena banyak elemen punya CSS `transition` yang membuat nilai
 * awal terbaca keliru; clearProps mengembalikan kontrol ke CSS (efek hover).
 */
const enter = (targets, from, opts = {}) =>
    gsap.fromTo(targets, { opacity: 0, ...from }, { opacity: 1, x: 0, y: 0, scale: 1, rotate: 0, clearProps: 'opacity,transform,translate,scale,rotate', ...opts });

/*
|--------------------------------------------------------------------------
| Semua animasi situs. Tanpa JS / dengan "reduce motion", konten tetap
| tampil utuh karena animasi hanya memakai gsap.from() saat diizinkan.
|--------------------------------------------------------------------------
*/
export function initAnimations() {
    const mm = gsap.matchMedia();
    mm.add('(prefers-reduced-motion: no-preference)', () => {
        heroIntro();
        rackBoot();
        ticker();
        reveals();
        counters();
        trackers();
        dashboard();
    });
    rackParticles();
    cartFly();
}

// ---------------------------------------------------------------- Hero

function heroIntro() {
    const title = $('[data-hero-title]');
    if (!title) return;

    const run = () => {
        const split = SplitText.create(title, { type: 'words' });
        gsap.timeline({ defaults: { ease: 'expo.out' } })
            .from(split.words, { yPercent: 60, opacity: 0, rotateX: -50, transformOrigin: '50% 100%', duration: 1, stagger: 0.05 })
            .from('[data-hero-underline]', { drawSVG: '0%', duration: 0.9, ease: 'power2.inOut' }, '-=0.45')
            .add(enter('[data-hero-fade]', { y: 22 }, { duration: 0.8, stagger: 0.1, ease: 'expo.out' }), '-=0.8');
    };
    document.fonts?.ready ? document.fonts.ready.then(run) : run();

    const bg = $('[data-hero-bg]');
    if (bg) {
        gsap.to(bg, { yPercent: 18, scale: 1.08, ease: 'none', scrollTrigger: { trigger: bg.parentElement, start: 'top top', end: 'bottom top', scrub: true } });
    }
}

/** Rack "booting": rangka tergambar, lalu perangkat masuk dari bawah, lalu LED menyala, lalu callout muncul. */
function rackBoot() {
    const stage = $('[data-rack-stage]');
    if (!stage) return;
    const q = gsap.utils.selector(stage);
    const leds = q('.rk-led');
    const lcd = q('.rk-lcd-text')[0];

    gsap.set(leds, { opacity: 0.12 });
    if (lcd) lcd.textContent = 'BOOT…';

    const tl = gsap.timeline({ delay: 0.35, defaults: { ease: 'power3.out' } });
    tl.from(q('.rk-body'), { opacity: 0, y: 30, duration: 0.8 })
        .from(q('.rk-draw'), { drawSVG: '0%', duration: 1.1, ease: 'power2.inOut', stagger: 0.1 }, '<')
        .from(q('.rk-tick'), { opacity: 0, duration: 0.2, stagger: 0.008 }, '-=0.8')
        .from(q('.rk-dev'), { x: 170, opacity: 0, duration: 0.55, ease: 'back.out(1.2)', stagger: { each: 0.075, from: 'end' } }, '-=0.5')
        .to(leds, { opacity: 1, duration: 0.03, stagger: { each: 0.006, from: 'end' } }, '-=0.25')
        .to(lcd, { duration: 0.9, scrambleText: { text: 'ONLINE', chars: '01', speed: 0.5 } }, '-=0.4')
        .from(q('.rk-callout-line'), { drawSVG: '0%', duration: 0.6, stagger: 0.18 }, '-=0.3')
        .from(q('.rk-callout'), { opacity: 0, x: (i) => (i === 2 ? -12 : 12), duration: 0.5, stagger: 0.18 }, '<0.25')
        .add(enter('[data-rack-spotlight]', { y: 30 }, { duration: 0.8, ease: 'power3.out' }), '-=0.6')
        .add(() => rackIdle(q));

    // Parallax miring mengikuti kursor
    const hero = stage.closest('section');
    const rx = gsap.quickTo(stage, 'rotationX', { duration: 0.9, ease: 'power3' });
    const ry = gsap.quickTo(stage, 'rotationY', { duration: 0.9, ease: 'power3' });
    hero.addEventListener('pointermove', (e) => {
        const r = hero.getBoundingClientRect();
        ry(((e.clientX - r.left) / r.width - 0.5) * 12);
        rx(-((e.clientY - r.top) / r.height - 0.5) * 6);
    });
    hero.addEventListener('pointerleave', () => {
        rx(0);
        ry(0);
    });
}

function rackIdle(q) {
    gsap.to(q('.rk-fan'), { rotation: 360, svgOrigin: '0 0', duration: 0.45, ease: 'none', repeat: -1 });

    // Kedip LED aktivitas acak (seperti lalu lintas data)
    q('.rk-led.act').forEach((led) => {
        gsap.to(led, {
            opacity: 0.15,
            duration: 0.05,
            ease: 'steps(1)',
            repeat: -1,
            yoyo: true,
            repeatDelay: gsap.utils.random(0.05, 1.6),
            delay: gsap.utils.random(0, 2),
        });
    });

    gsap.fromTo(q('.rk-sheen'), { x: -90 }, { x: 420, duration: 1.6, ease: 'power2.inOut', repeat: -1, repeatDelay: 4 });
    gsap.to(q('.rk-ping'), { scale: 2.2, opacity: 0, transformOrigin: '50% 50%', duration: 1.6, ease: 'power1.out', repeat: -1, stagger: 0.4 });
    gsap.to(q('.rk-cold'), { opacity: 0.55, duration: 2.2, ease: 'sine.inOut', repeat: -1, yoyo: true });

    const temp = q('.rk-temp')[0];
    if (temp) {
        const tick = () => {
            temp.textContent = `${fmt(gsap.utils.random(23.6, 24.8, 0.1), 1)}°C`;
            gsap.delayedCall(2.4, tick);
        };
        tick();
    }
}

/**
 * Partikel di atas ilustrasi rack: udara dingin naik dari ubin perforated,
 * udara panas mengepul dari kipas atap seperti asap, inilah "hio"-nya BinusRack.
 */
function rackParticles() {
    const canvas = $('[data-rack-particles]');
    if (!canvas || reduce()) return;
    const ctx = canvas.getContext('2d');
    const VB = { x: -60, w: 540, h: 600 };
    const fans = [[165, 107], [265, 107]];
    const svg = canvas.parentElement.querySelector('svg');
    const section = canvas.closest('section');
    let W = 0;
    let H = 0;
    let s = 1;
    let ox = 0; // posisi SVG di dalam kanvas (kanvas lebih tinggi dari SVG)
    let oy = 0;
    let topLimit = 0; // batas atas yang benar-benar terlihat (tepi atas hero)
    let visible = true;
    let started = false;
    const parts = [];

    const resize = () => {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        W = canvas.clientWidth;
        H = canvas.clientHeight;
        canvas.width = W * dpr;
        canvas.height = H * dpr;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const cr = canvas.getBoundingClientRect();
        const sr = svg.getBoundingClientRect();
        s = sr.width / VB.w;
        ox = sr.left - cr.left;
        oy = sr.top - cr.top;
        topLimit = section ? Math.max(0, section.getBoundingClientRect().top - cr.top) : 0;
    };
    new ResizeObserver(resize).observe(canvas);
    resize();
    new IntersectionObserver(([e]) => (visible = e.isIntersecting)).observe(canvas);
    setTimeout(() => (started = true), 2600); // mulai setelah rack selesai "booting"

    const px = (x) => ox + (x - VB.x) * s;
    const py = (y) => oy + y * s;
    const rnd = gsap.utils.random;

    const spawnHot = () => {
        const [fx, fy] = fans[Math.random() < 0.5 ? 0 : 1];
        parts.push({ hot: true, x: px(fx + rnd(-14, 14)), y: py(fy), vx: rnd(-0.1, 0.1) * s, vy: -rnd(0.4, 0.85) * s, r: rnd(3, 5) * s, grow: rnd(0.07, 0.14) * s, sway: rnd(0.35, 0.7) * s, phase: rnd(0, 6.28), life: 0, max: rnd(190, 300) });
    };
    const spawnCold = () => {
        parts.push({ hot: false, x: px(rnd(70, 330)), y: py(rnd(560, 585)), vx: rnd(-0.05, 0.05) * s, vy: -rnd(0.25, 0.55) * s, r: rnd(1.6, 3) * s, grow: 0.012 * s, sway: 0.15 * s, phase: rnd(0, 6.28), life: 0, max: rnd(90, 150) });
    };

    let last = performance.now();
    const frame = (now) => {
        requestAnimationFrame(frame);
        const dt = Math.min((now - last) / 16.67, 3);
        last = now;
        if (!visible || !W) return;
        if (started) {
            if (Math.random() < 0.85 * dt) spawnHot();
            if (Math.random() < 0.7 * dt) spawnCold();
        }
        ctx.clearRect(0, 0, W, H);
        ctx.globalCompositeOperation = 'lighter';
        for (let i = parts.length - 1; i >= 0; i--) {
            const p = parts[i];
            p.life += dt;
            const t = p.life / p.max;
            if (t >= 1) {
                parts.splice(i, 1);
                continue;
            }
            p.x += (p.vx + Math.sin(p.life * 0.045 + p.phase) * p.sway * t) * dt;
            p.y += p.vy * dt;
            p.r += p.grow * dt;
            // Asap memudar perlahan sebelum mencapai tepi atas yang terlihat, tidak ada potongan tajam.
            const k = Math.min(1, Math.max(0, (p.y - p.r * 0.4 - topLimit) / (130 * Math.max(s, 0.6))));
            if (k <= 0) {
                parts.splice(i, 1);
                continue;
            }
            const fadeTop = k * k * (3 - 2 * k); // smoothstep
            const a = (t < 0.12 ? t / 0.12 : 1 - (t - 0.12) / 0.88) * (p.hot ? (t < 0.3 ? 0.22 : 0.16) : 0.6) * fadeTop;
            // Panas: oranye, lalu merah, lalu abu-abu asap. Dingin: biru.
            let c = [95, 177, 239];
            if (p.hot) c = t < 0.22 ? [245, 148, 10] : t < 0.45 ? [214, 96, 70] : [110, 128, 150];
            const g = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r);
            g.addColorStop(0, `rgba(${c[0]},${c[1]},${c[2]},${a})`);
            g.addColorStop(1, `rgba(${c[0]},${c[1]},${c[2]},0)`);
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fill();
        }
    };
    requestAnimationFrame(frame);
}

// ---------------------------------------------------------------- Ticker

function ticker() {
    const track = $('[data-ticker]');
    if (!track) return;
    const loop = gsap.to(track, { xPercent: -50, duration: 38, ease: 'none', repeat: -1 });
    // Makin cepat saat halaman di-scroll
    ScrollTrigger.create({
        onUpdate: (self) => {
            const boost = 1 + Math.min(Math.abs(self.getVelocity()) / 250, 5);
            gsap.to(loop, { timeScale: boost, duration: 0.2, overwrite: true, onComplete: () => gsap.to(loop, { timeScale: 1, duration: 1.2 }) });
        },
    });
}

// ---------------------------------------------------------------- Scroll reveal

function reveals() {
    $$('[data-reveal]').forEach((el) => {
        enter(el, { y: 36 }, { duration: 0.9, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 88%', once: true } });
    });

    $$('[data-reveal-group]').forEach((group) => {
        enter(group.children, { y: 40 }, { duration: 0.8, ease: 'power3.out', stagger: 0.08, scrollTrigger: { trigger: group, start: 'top 86%', once: true } });
    });

    $$('[data-wipe]').forEach((el, i) => {
        const delay = (i % 4) * 0.08;
        const trigger = { trigger: el, start: 'top 90%', once: true };
        gsap.fromTo(el, { clipPath: 'inset(100% 0% 0% 0% round 24px)' }, { clipPath: 'inset(0% 0% 0% 0% round 24px)', duration: 1.2, ease: 'expo.out', delay, clearProps: 'clipPath', scrollTrigger: trigger });
        const img = $('img', el);
        if (img) gsap.fromTo(img, { scale: 1.25 }, { scale: 1, duration: 1.6, ease: 'expo.out', delay, clearProps: 'transform,scale', scrollTrigger: trigger });
    });

    // Label eyebrow "01. KATEGORI" diacak seperti data yang sedang dimuat
    $$('[data-scramble]').forEach((el) => {
        const text = el.textContent.trim();
        gsap.to(el, { duration: 1.1, scrambleText: { text, chars: '01#<>/', speed: 0.6, revealDelay: 0.25 }, scrollTrigger: { trigger: el, start: 'top 92%', once: true } });
    });
}

// ---------------------------------------------------------------- Angka berjalan

function counters() {
    $$('[data-count]').forEach((el) => {
        const end = parseFloat(el.dataset.count);
        const dec = Number(el.dataset.decimals || 0);
        const prefix = el.dataset.prefix || '';
        const obj = { v: 0 };
        el.textContent = prefix + fmt(0, dec);
        gsap.to(obj, {
            v: end,
            duration: 1.8,
            ease: 'power2.out',
            scrollTrigger: { trigger: el, start: 'top 92%', once: true },
            onUpdate: () => (el.textContent = prefix + fmt(obj.v, dec)),
        });
    });
}

// ---------------------------------------------------------------- Pelacak pesanan

/** Truk melaju di sepanjang garis progres sampai ke langkah status pesanan saat ini. */
function trackers() {
    $$('[data-tracker]').forEach((el) => {
        const step = Number(el.dataset.step);
        const fill = $('[data-tracker-fill]', el);
        const truck = $('[data-tracker-truck]', el);
        const dots = $$('[data-tracker-dot]', el);
        const target = Math.max(0, (step - 1) / 4) * 100;

        const tl = gsap.timeline({ scrollTrigger: { trigger: el, start: 'top 85%', once: true } });
        tl.add(enter(dots, { scale: 0.4 }, { duration: 0.45, ease: 'back.out(2)', stagger: 0.08 }))
            .fromTo(fill, { width: '0%' }, { width: `${target}%`, duration: 1.4, ease: 'power2.inOut' }, '-=0.1');
        if (truck) {
            tl.fromTo(truck, { left: '0%' }, { left: `${target}%`, duration: 1.4, ease: 'power2.inOut' }, '<')
                .to(truck, { y: -2, duration: 0.12, repeat: 11, yoyo: true, ease: 'sine.inOut' }, '<');
        }
    });
}

// ---------------------------------------------------------------- Dashboard admin

function dashboard() {
    const bars = $$('[data-dash-bar]');
    if (bars.length) gsap.fromTo(bars, { scaleY: 0 }, { scaleY: 1, transformOrigin: '50% 100%', duration: 0.9, ease: 'power3.out', stagger: 0.04, delay: 0.2, clearProps: 'transform,scale' });
    const kpis = $$('[data-kpi]');
    if (kpis.length) enter(kpis, { y: 20 }, { duration: 0.6, ease: 'power3.out', stagger: 0.07 });
}

// ---------------------------------------------------------------- Tambah ke keranjang (AJAX + animasi terbang)

function cartFly() {
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-cart-form]');
        if (!form || e.submitter?.name === 'buy_now') return;
        e.preventDefault();

        const btn = e.submitter;
        if (btn) btn.disabled = true;
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (res.status === 401 || res.status === 419) {
                // Belum login / sesi habis: kirim biasa agar diarahkan ke halaman login lalu kembali.
                form.removeAttribute('data-cart-form');
                form.submit();
                return;
            }
            const data = await res.json();
            if (!res.ok) {
                window.dispatchEvent(new CustomEvent('cart-error', { detail: data.message || 'Gagal menambahkan produk.' }));
                return;
            }
            flyToCart(form, data.count, () => window.dispatchEvent(new CustomEvent('cart-added', { detail: data.item })));
        } catch (err) {
            form.removeAttribute('data-cart-form');
            form.submit();
        } finally {
            if (btn) btn.disabled = false;
        }
    });
}

function flyToCart(form, count, onDone) {
    const cart = $('[data-cart-icon]');
    const badge = $('[data-cart-badge]');
    let finished = false;
    const updateBadge = () => {
        if (finished) return;
        finished = true;
        onDone?.();
        if (!badge) return;
        badge.textContent = count > 99 ? '99+' : count;
        badge.classList.remove('hidden');
        badge.classList.add('grid');
        if (!reduce()) gsap.fromTo(badge, { scale: 1.8 }, { scale: 1, duration: 0.5, ease: 'back.out(3)' });
    };

    const source = form.closest('article')?.querySelector('img') ?? $$('[data-product-gallery] img').find((i) => i.offsetParent !== null);
    if (!cart || !source || reduce()) return updateBadge();

    const from = source.getBoundingClientRect();
    const to = cart.getBoundingClientRect();
    const size = Math.min(from.width, 120);
    const clone = source.cloneNode();
    Object.assign(clone.style, {
        position: 'fixed',
        left: `${from.left + from.width / 2 - size / 2}px`,
        top: `${from.top + from.height / 2 - size / 2}px`,
        width: `${size}px`,
        height: `${size}px`,
        objectFit: 'cover',
        borderRadius: '18px',
        zIndex: 70,
        pointerEvents: 'none',
        boxShadow: '0 20px 40px -12px rgba(10,22,34,.45)',
    });
    document.body.appendChild(clone);

    const dx = to.left + to.width / 2 - (from.left + from.width / 2);
    const dy = to.top + to.height / 2 - (from.top + from.height / 2);
    // Pengaman: bila tab tidak aktif (animasi dijeda browser), tetap bersihkan & perbarui badge.
    const fallback = setTimeout(() => {
        clone.remove();
        updateBadge();
    }, 2000);
    gsap.timeline({ onComplete: () => (clearTimeout(fallback), clone.remove()) })
        .to(clone, { scale: 1.08, duration: 0.15, ease: 'power2.out' })
        .to(clone, {
            duration: 0.85,
            ease: 'power2.inOut',
            motionPath: { path: [{ x: 0, y: 0 }, { x: dx * 0.45, y: Math.min(dy, 0) - 140 }, { x: dx, y: dy }], curviness: 1.3 },
            scale: 0.12,
            rotation: 20,
            opacity: 0.6,
        })
        .add(() => {
            updateBadge();
            gsap.fromTo(cart, { rotation: -14 }, { rotation: 0, duration: 0.7, ease: 'elastic.out(1.2, 0.35)' });
        });
}
