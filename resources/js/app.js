import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { initAnimations } from './animations.js';

Alpine.plugin(collapse);

const rupiah = (n) => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
window.rupiah = rupiah;

/* -----------------------------------------------------------------
 | Checkout: ambil ongkir via AJAX saat provinsi/kota berubah
 * ----------------------------------------------------------------- */
Alpine.data('checkout', ({ shippingUrl, subtotal, mode, courier = '', province = '', city = '' }) => ({
    province,
    city,
    courier,
    quotes: [],
    zoneLabel: '',
    weight: 0,
    loading: false,
    submitting: false, // cegah pesanan dobel saat tombol diklik berkali-kali
    error: '',
    timer: null,
    lastZone: undefined,

    init() {
        if (this.province) this.fetchQuotes();
        this.$watch('province', () => this.fetchQuotes());
    },

    cityChanged() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.fetchQuotes(), 450);
    },

    async fetchQuotes() {
        if (!this.province) {
            this.quotes = [];
            return;
        }
        this.loading = true;
        this.error = '';
        try {
            const params = new URLSearchParams({ province: this.province, city: this.city || '', mode });
            const res = await fetch(`${shippingUrl}?${params}`, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error('Gagal');
            const data = await res.json();
            const zoneChanged = this.lastZone !== undefined && this.lastZone !== data.zone;
            this.quotes = data.quotes;
            this.zoneLabel = data.zone_label;
            this.weight = data.weight;
            // Zona berubah, lalu pilih kurir termurah (daftar sudah urut dari server).
            if (zoneChanged || !this.quotes.some((q) => q.code === this.courier)) {
                this.courier = this.quotes[0]?.code ?? '';
            }
            this.lastZone = data.zone;
        } catch (e) {
            this.error = 'Gagal memuat ongkos kirim. Periksa koneksi lalu coba lagi.';
        } finally {
            this.loading = false;
        }
    },

    get selected() {
        return this.quotes.find((q) => q.code === this.courier);
    },
    get shippingCost() {
        return this.selected ? this.selected.cost : 0;
    },
    get total() {
        return subtotal + this.shippingCost;
    },
    rupiah,
}));

/* -----------------------------------------------------------------
 | Hitung mundur batas pembayaran
 * ----------------------------------------------------------------- */
Alpine.data('countdown', (deadline, { reloadOnEnd = false } = {}) => ({
    remaining: 0,
    init() {
        const end = new Date(deadline).getTime();
        const tick = () => (this.remaining = Math.max(0, end - Date.now()));
        tick();
        const id = setInterval(() => {
            tick();
            if (this.remaining <= 0) {
                clearInterval(id);
                // Waktu bayar habis saat halaman terbuka: muat ulang agar status "dibatalkan" langsung terlihat.
                if (reloadOnEnd) setTimeout(() => window.location.reload(), 1500);
            }
        }, 1000);
    },
    part(unit) {
        const s = Math.floor(this.remaining / 1000);
        const v = { h: Math.floor(s / 3600), m: Math.floor((s % 3600) / 60), s: s % 60 }[unit];
        return String(v).padStart(2, '0');
    },
}));

/* -----------------------------------------------------------------
 | Kalkulator ukuran rack (halaman beranda)
 * ----------------------------------------------------------------- */
Alpine.data('rackCalculator', () => ({
    devices: [
        { key: 'server1', label: 'Server 1U', u: 1, qty: 2, color: 'bg-primary-500' },
        { key: 'server2', label: 'Server 2U', u: 2, qty: 1, color: 'bg-primary-700' },
        { key: 'switch', label: 'Switch', u: 1, qty: 2, color: 'bg-emerald-500' },
        { key: 'patch', label: 'Patch Panel', u: 1, qty: 2, color: 'bg-slate-400' },
        { key: 'cable', label: 'Cable Manager', u: 1, qty: 2, color: 'bg-slate-600' },
        { key: 'ups', label: 'UPS Rackmount', u: 2, qty: 1, color: 'bg-accent-500' },
        { key: 'storage', label: 'Storage / NAS', u: 4, qty: 0, color: 'bg-indigo-500' },
        { key: 'shelf', label: 'Shelf (NVR/Modem)', u: 1, qty: 0, color: 'bg-rose-400' },
    ],
    growth: 30,
    sizes: [6, 9, 12, 15, 20, 27, 32, 42, 45],

    get used() {
        return this.devices.reduce((t, d) => t + d.u * d.qty, 0);
    },
    get needed() {
        return Math.ceil(this.used * (1 + this.growth / 100));
    },
    get racks() {
        return Math.max(1, Math.ceil(this.needed / 45));
    },
    get size() {
        const perRack = Math.ceil(this.needed / this.racks);
        return this.sizes.find((s) => s >= perRack) ?? 45;
    },
    get category() {
        const heavy = this.devices.some((d) => ['server2', 'storage'].includes(d.key) && d.qty > 0);
        return this.size <= 15 && !heavy ? 'wallmount-rack' : 'close-rack';
    },
    get categoryLabel() {
        return this.category === 'wallmount-rack' ? 'Wallmount Rack' : 'Close Rack';
    },
    get usage() {
        return this.used === 0 ? 0 : Math.min(100, Math.round((this.used / (this.size * this.racks)) * 100));
    },
    /** Slot rack dari atas ke bawah untuk visualisasi (rack pertama saja). */
    get slots() {
        const slots = [];
        for (const d of this.devices) {
            for (let i = 0; i < d.qty; i++) slots.push({ label: d.label, u: d.u, color: d.color });
        }
        const filled = [];
        let total = 0;
        for (const s of slots) {
            if (total + s.u > this.size) break;
            filled.push(s);
            total += s.u;
        }
        return { filled, free: Math.max(0, this.size - total) };
    },
    inc(d) {
        d.qty = Math.min(d.qty + 1, 40);
    },
    dec(d) {
        d.qty = Math.max(d.qty - 1, 0);
    },
    get link() {
        return `/products?category=${this.category}&search=${this.size}U`;
    },
}));

/* -----------------------------------------------------------------
 | Salin teks ke clipboard (nomor VA, resi, dll)
 * ----------------------------------------------------------------- */
Alpine.data('copy', (text) => ({
    copied: false,
    async copy() {
        try {
            await navigator.clipboard.writeText(text.replace(/\s/g, ''));
        } catch (e) {
            /* clipboard tidak tersedia, abaikan */
        }
        this.copied = true;
        setTimeout(() => (this.copied = false), 1800);
    },
}));

/* -----------------------------------------------------------------
 | Pratinjau file upload (bukti bayar & gambar produk admin)
 * ----------------------------------------------------------------- */
/** Perkecil foto (mis. foto struk dari HP 4 MB) menjadi JPEG di bawah batas, langsung di browser. */
async function shrinkImage(file, maxBytes) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return null;
    let bitmap;
    try {
        bitmap = await createImageBitmap(file);
    } catch {
        return null;
    }
    for (const [edge, quality] of [[2000, 0.85], [1600, 0.8], [1280, 0.75], [1024, 0.7]]) {
        const scale = Math.min(1, edge / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff'; // PNG transparan jadi latar putih, bukan hitam
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
        if (blob && blob.size <= maxBytes) {
            return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
        }
    }
    return null;
}

const mb = (bytes) => (bytes / 1048576).toFixed(1).replace('.', ',');

Alpine.data('filePreview', ({ maxBytes = null, maxLabel = '', shrink = false } = {}) => ({
    previews: [],
    fileName: '',
    dragging: false,
    error: '',
    notice: '',
    processing: false,
    submitting: false,
    async pick(event) {
        const input = event.target;
        let files = Array.from(input.files || []);
        this.error = '';
        this.notice = '';

        // Cek ukuran di browser dulu, supaya pembeli tidak menunggu upload yang pasti ditolak server.
        const tooBig = maxBytes ? files.find((f) => f.size > maxBytes) : null;
        if (tooBig && shrink && files.length === 1) {
            this.processing = true;
            const smaller = await shrinkImage(tooBig, maxBytes);
            this.processing = false;
            if (smaller) {
                const dt = new DataTransfer();
                dt.items.add(smaller);
                input.files = dt.files;
                files = [smaller];
                this.notice = `Foto ${mb(tooBig.size)} MB otomatis diperkecil menjadi ${mb(smaller.size)} MB agar bisa diunggah.`;
            }
        }

        const stillTooBig = maxBytes ? files.find((f) => f.size > maxBytes) : null;
        if (stillTooBig) {
            this.error = `${stillTooBig.name} berukuran ${mb(stillTooBig.size)} MB, melebihi batas ${maxLabel}. Kecilkan atau kompres file terlebih dahulu.`;
            input.value = '';
            this.fileName = '';
            this.previews = [];
            return;
        }
        this.fileName = files.map((f) => f.name).join(', ');
        this.previews = files
            .filter((f) => f.type.startsWith('image/'))
            .map((f) => ({ name: f.name, url: URL.createObjectURL(f) }));
    },
}));

window.Alpine = Alpine;

/*
 | Satu browser = satu sesi login. Bila di tab lain pengguna keluar atau masuk dengan akun lain,
 | tab ini memberi tahu, supaya tidak terlanjur menekan tombol atas nama akun yang sudah berganti.
 */
function watchAccountSwitch() {
    const meta = document.querySelector('meta[name="auth-user"]');
    if (!meta) return;
    const KEY = 'binusrack.auth';
    const me = meta.content;
    const read = () => {
        try {
            return JSON.parse(localStorage.getItem(KEY) || 'null');
        } catch {
            return null;
        }
    };
    try {
        localStorage.setItem(KEY, JSON.stringify({ id: me, name: meta.dataset.name || '' }));
    } catch {
        return; // penyimpanan browser tidak tersedia: lewati
    }

    let banner = null;
    const check = () => {
        const now = read();
        if (!now || now.id === me) {
            banner?.remove();
            banner = null;
            return;
        }
        const what = now.id === 'guest' ? 'Anda keluar dari akun di tab lain.' : `Tab lain sekarang masuk sebagai ${now.name}.`;
        if (!banner) {
            banner = document.createElement('div');
            banner.setAttribute('role', 'alert');
            banner.className = 'fixed inset-x-0 top-0 z-[80] flex flex-wrap items-center justify-center gap-x-4 gap-y-2 bg-amber-400 px-4 py-3 text-center text-sm font-medium text-ink-950 shadow-lift';
            banner.innerHTML = '<span data-text></span><button type="button" class="rounded-lg bg-ink-950 px-3 py-1.5 text-xs font-semibold text-white hover:bg-ink-800">Muat ulang halaman</button>';
            banner.querySelector('button').addEventListener('click', () => window.location.reload());
            document.body.appendChild(banner);
        }
        banner.querySelector('[data-text]').textContent = `${what} Satu browser hanya bisa memakai satu akun, jadi halaman ini sudah tidak sesuai.`;
    };

    window.addEventListener('storage', (e) => e.key === KEY && check());
    document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && check());
}

// Three.js (±600 KB) hanya dimuat di halaman Simulasi Rack 3D.
const boot = () => {
    Alpine.start();
    initAnimations();
    watchAccountSwitch();
};

if (document.querySelector('[data-rack-simulator]')) {
    import('./rack-simulator.js')
        .then(({ register }) => register(Alpine))
        .finally(boot);
} else {
    boot();
}
