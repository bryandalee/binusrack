import { RackScene } from './rack-scene.js';

/*
 | Simulasi Rack 3D: state & logika "muat atau tidak".
 | Posisi perangkat (pos) = nomor U paling bawah yang ditempati (U1 = paling bawah).
 */

const NETWORK = ['patch', 'cable', 'switch', 'router'];
const STORAGE_KEY = 'binusrack.simulator.v1';
const PDU_WATT = 3500; // kapasitas aman PDU 16 A @ 220 V
const rupiah = (n) => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
const fmt = (n, d = 0) => Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: d });

export function register(Alpine) {
    Alpine.data('rackSimulator', () => {
        let scene = null;
        let uid = 1;

        return {
            racks: [],
            presets: {},
            scenarios: {},
            accessories: {},
            rackSlug: null,
            devices: [],
            selectedUid: null,
            doorOpen: true,
            xray: false,
            view: 'iso',
            tooltip: null,
            webglError: false,
            showCustom: false,
            custom: { name: 'Perangkat Custom', u: 1, depth: 500, weight: 10, power: 150 },
            includeAccessories: true,
            copied: false,
            toast: '',
            rupiah,
            fmt,

            init() {
                const data = JSON.parse(document.getElementById('rack-sim-data').textContent);
                this.racks = data.racks;
                this.presets = data.presets;
                this.scenarios = data.scenarios;
                this.accessories = data.accessories;

                const params = new URLSearchParams(location.search);
                const fromRack = params.get('rack');
                let loaded = params.get('config') ? this.loadConfig(params.get('config')) : false;
                if (!loaded && fromRack && this.racks.some((r) => r.slug === fromRack)) {
                    const rack = this.racks.find((r) => r.slug === fromRack);
                    this.applyScenario(rack.type === 'wallmount' ? 'kantor' : 'ukm', fromRack);
                    loaded = true;
                }
                if (!loaded) loaded = this.loadSaved();
                if (!loaded) this.applyScenario('ukm');

                try {
                    scene = new RackScene(this.$refs.viewport, {
                        onSelect: (id) => this.select(id),
                        onMove: (id, pos) => this.setPos(id, pos),
                        onHover: (info) => (this.tooltip = info ? { ...info, device: this.devices.find((d) => d.uid === info.uid) } : null),
                    });
                    scene.setRack(this.rack);
                    scene.setView('iso', false);
                } catch (e) {
                    console.error(e);
                    this.webglError = true;
                }
                this.sync();

                this.$watch('rackSlug', () => this.onRackChange());
                this.$watch('doorOpen', (v) => scene?.setDoor(v));
                this.$watch('xray', (v) => scene?.setXray(v));
            },

            // ---------------------------------------------------------- Data turunan

            get rack() {
                return this.racks.find((r) => r.slug === this.rackSlug) ?? this.racks[0];
            },

            get sortedDevices() {
                return [...this.devices].sort((a, b) => (b.pos ?? 999) - (a.pos ?? 999));
            },

            get selected() {
                return this.devices.find((d) => d.uid === this.selectedUid) ?? null;
            },

            analyze(rack, devices) {
                const per = {};
                const issues = [];
                const totalU = devices.reduce((s, d) => s + d.u, 0);
                const usedU = devices.filter((d) => d.pos).reduce((s, d) => s + d.u, 0);
                const weight = devices.reduce((s, d) => s + d.weight, 0);
                const power = devices.reduce((s, d) => s + d.power, 0);
                const maxDepth = devices.reduce((m, d) => Math.max(m, d.depth), 0);
                const unplaced = devices.filter((d) => !d.pos);

                // Catatan per perangkat dikelompokkan per jenis, mis. "4× Server GPU …".
                const groups = new Map();
                const note = (kind, d, level, text) => {
                    const k = `${kind}|${base(d)}|${d.depth}|${d.weight}`;
                    if (!groups.has(k)) groups.set(k, { level, uid: d.uid, depth: kind === 'depth', count: 0, text });
                    groups.get(k).count++;
                };
                const base = (d) => d.name.replace(/ #\d+$/, '');

                for (const d of devices) {
                    const reasons = [];
                    let level = 'ok';
                    const overflow = d.depth - rack.usableDepth;
                    if (!d.pos) {
                        level = 'error';
                        reasons.push('Tidak kebagian slot U');
                    }
                    if (overflow > 0) {
                        level = 'error';
                        reasons.push(`Terlalu dalam ${fmt(overflow)} mm`);
                        note('depth', d, 'error', (n) => `${n}${base(d)} sedalam ${fmt(d.depth)} mm, padahal ruang pasang rack hanya ${fmt(rack.usableDepth)} mm, tidak ada ruang untuk rel belakang & kabel daya.`);
                    } else if (overflow > -50 && d.depth >= 200) {
                        if (level === 'ok') level = 'warn';
                        reasons.push(`Sisa ruang kabel ${fmt(-overflow)} mm`);
                        note('tight', d, 'warn', (n) => `${n}${base(d)} pas-pasan: sisa ruang kabel di belakang hanya ${fmt(-overflow)} mm.`);
                    }
                    if (rack.type === 'open2' && d.weight > 15) {
                        if (level === 'ok') level = 'warn';
                        reasons.push('Terlalu berat untuk 2-post');
                        note('2post', d, 'warn', (n) => `${n}${base(d)} (${fmt(d.weight, 1)} kg) sebaiknya dipasang di rack 4-post, bukan 2-post.`);
                    }
                    per[d.uid] = { level, reasons, overflow: Math.max(0, overflow) };
                }
                for (const g of groups.values()) {
                    issues.push({ level: g.level, uid: g.uid, depth: g.depth, text: g.text(g.count > 1 ? `${g.count}× ` : '') });
                }

                if (unplaced.length) {
                    issues.unshift({ level: 'error', text: `${unplaced.length} perangkat tidak kebagian slot: total kebutuhan ${totalU}U, rack hanya ${rack.units}U.` });
                }

                const wPct = rack.load ? (weight / rack.load) * 100 : 0;
                if (weight > rack.load) {
                    issues.unshift({ level: 'error', text: `Total berat ${fmt(weight, 1)} kg melebihi kapasitas beban rack ${fmt(rack.load)} kg.` });
                } else if (wPct > 80) {
                    issues.push({ level: 'warn', text: `Beban sudah ${fmt(wPct)}% dari kapasitas ${fmt(rack.load)} kg.` });
                }

                const uPct = (totalU / rack.units) * 100;
                if (!unplaced.length && uPct > 90 && devices.length) {
                    issues.push({ level: 'warn', text: `Sisa ruang hanya ${rack.units - usedU}U, tidak ada ruang untuk ekspansi.` });
                }

                const placedHeavy = devices.filter((d) => d.pos);
                const placedWeight = placedHeavy.reduce((s, d) => s + d.weight, 0);
                if (placedWeight > 40) {
                    const com = placedHeavy.reduce((s, d) => s + d.weight * (d.pos - 1 + d.u / 2), 0) / placedWeight / rack.units;
                    if (com > 0.55) {
                        issues.push({ level: 'warn', action: 'arrange', text: 'Titik berat terlalu tinggi. Taruh UPS, storage, dan server berat di bagian bawah agar rack stabil.' });
                    }
                }

                const pdus = Math.max(1, Math.ceil(power / PDU_WATT));
                if (power > PDU_WATT) {
                    issues.push({ level: 'info', text: `Daya ${fmt(power)} W butuh ${pdus} PDU 16 A (atau PDU 32 A) dengan jalur listrik terpisah.` });
                }
                if (power > 5000) {
                    issues.push({ level: 'info', text: `Panas ±${fmt(power * 3.412)} BTU/jam. Pertimbangkan aisle containment atau in-row cooling.` });
                }

                const hasError = issues.some((i) => i.level === 'error') || Object.values(per).some((p) => p.level === 'error');
                const hasWarn = issues.some((i) => i.level === 'warn');
                return {
                    status: hasError ? 'error' : hasWarn ? 'warn' : 'ok',
                    per,
                    issues,
                    totalU,
                    usedU,
                    freeU: rack.units - usedU,
                    weight,
                    power,
                    btu: power * 3.412,
                    pdus,
                    maxDepth,
                    uPct,
                    wPct,
                    dPct: rack.usableDepth ? (maxDepth / rack.usableDepth) * 100 : 0,
                };
            },

            get analysis() {
                return this.analyze(this.rack, this.devices);
            },

            get verdict() {
                const a = this.analysis;
                if (!this.devices.length) return { title: 'Belum ada perangkat', text: 'Tambahkan perangkat dari daftar di kiri untuk mulai menguji.' };
                const counts = a.issues.filter((i) => i.level !== 'info').length;
                return {
                    ok: { title: 'MUAT', text: `Semua ${this.devices.length} perangkat muat di ${this.rack.name}, sisa ${a.freeU}U untuk ekspansi.` },
                    warn: { title: 'MUAT, DENGAN CATATAN', text: `Perangkat muat, tapi ada ${counts} hal yang perlu diperhatikan.` },
                    error: { title: 'TIDAK MUAT', text: `Ada ${counts} masalah yang membuat konfigurasi ini tidak bisa dipasang.` },
                }[a.status];
            },

            /** Rack termurah dari katalog yang memuat semua perangkat dengan aman. */
            get recommendation() {
                if (!this.devices.length || this.analysis.status === 'ok') return null;
                // Urutan prioritas: tanpa catatan, lalu jenis sama (tertutup/terbuka), lalu harga termurah.
                const enclosed = (r) => (r.type === 'close' || r.type === 'wallmount' ? 0 : 1);
                const mine = enclosed(this.rack);
                const cands = this.racks
                    .filter((r) => r.slug !== this.rackSlug)
                    .map((r) => ({ rack: r, a: this.analyze(r, this.arrange(r, this.devices)) }))
                    .filter((c) => c.a.status !== 'error')
                    .sort((x, y) =>
                        (x.a.status === 'ok' ? 0 : 1) - (y.a.status === 'ok' ? 0 : 1)
                        || (enclosed(x.rack) !== mine) - (enclosed(y.rack) !== mine)
                        || x.rack.price - y.rack.price);
                return cands[0] ?? { none: true };
            },

            get cartLines() {
                const lines = [{ id: this.rack.id, name: this.rack.name, qty: 1, price: this.rack.price }];
                if (this.includeAccessories) {
                    const counts = {};
                    for (const d of this.devices) if (d.sku && this.accessories[d.sku]) counts[d.sku] = (counts[d.sku] ?? 0) + 1;
                    for (const [sku, qty] of Object.entries(counts)) {
                        const acc = this.accessories[sku];
                        lines.push({ id: acc.id, name: acc.name, qty, price: acc.price });
                    }
                }
                return lines;
            },

            get cartTotal() {
                return this.cartLines.reduce((s, l) => s + l.price * l.qty, 0);
            },

            // ---------------------------------------------------------- Penempatan

            makeDevice(key, extra = null) {
                const p = key === 'custom' ? null : this.presets[key];
                if (key !== 'custom' && !p) return null;
                const base = p ?? {
                    name: extra?.[0] ?? this.custom.name,
                    type: 'custom',
                    u: Number(extra?.[1] ?? this.custom.u),
                    depth: Number(extra?.[2] ?? this.custom.depth),
                    weight: Number(extra?.[3] ?? this.custom.weight),
                    power: Number(extra?.[4] ?? this.custom.power),
                };
                const same = this.devices.filter((d) => d.key === key).length;
                return {
                    uid: uid++,
                    key,
                    name: same && key !== 'custom' ? `${base.name} #${same + 1}` : base.name,
                    type: base.type,
                    u: Math.min(Math.max(1, Math.round(base.u)), 20),
                    depth: Math.max(10, Math.round(base.depth)),
                    weight: Math.max(0, Number(base.weight)),
                    power: Math.max(0, Number(base.power)),
                    sku: base.sku ?? null,
                    pos: null,
                };
            },

            free(rack, devices, pos, u, ignoreUid = null) {
                if (pos < 1 || pos + u - 1 > rack.units) return false;
                return !devices.some((d) => d.pos && d.uid !== ignoreUid && pos <= d.pos + d.u - 1 && d.pos <= pos + u - 1);
            },

            findSlot(rack, devices, u, fromTop) {
                if (fromTop) {
                    for (let p = rack.units - u + 1; p >= 1; p--) if (this.free(rack, devices, p, u)) return p;
                } else {
                    for (let p = 1; p + u - 1 <= rack.units; p++) if (this.free(rack, devices, p, u)) return p;
                }
                return null;
            },

            /** Susun otomatis: perangkat berat dari bawah, perangkat jaringan dari atas. */
            arrange(rack, devices) {
                const list = devices.map((d) => ({ ...d, pos: null }));
                const heavy = list.filter((d) => !NETWORK.includes(d.type)).sort((a, b) => b.weight - a.weight);
                const net = list.filter((d) => NETWORK.includes(d.type));
                for (const d of heavy) d.pos = this.findSlot(rack, list, d.u, false);
                for (const d of net) d.pos = this.findSlot(rack, list, d.u, true);
                return list;
            },

            addDevice(key) {
                const d = this.makeDevice(key);
                if (!d) return;
                d.pos = this.findSlot(this.rack, this.devices, d.u, NETWORK.includes(d.type));
                this.devices.push(d);
                this.selectedUid = d.uid;
                if (!d.pos) this.flash(`${d.name} tidak kebagian slot, rack sudah penuh.`);
                this.sync();
            },

            addCustom() {
                this.addDevice('custom');
                this.showCustom = false;
            },

            remove(id) {
                this.devices = this.devices.filter((d) => d.uid !== id);
                if (this.selectedUid === id) this.selectedUid = null;
                this.sync();
            },

            duplicate(id) {
                const src = this.devices.find((d) => d.uid === id);
                if (!src) return;
                const d = { ...src, uid: uid++, pos: null };
                d.pos = this.findSlot(this.rack, this.devices, d.u, NETWORK.includes(d.type));
                this.devices.push(d);
                this.selectedUid = d.uid;
                this.sync();
            },

            setPos(id, pos) {
                const d = this.devices.find((x) => x.uid === id);
                if (!d || !d.pos || pos === d.pos) return false;
                if (this.free(this.rack, this.devices, pos, d.u, id)) {
                    d.pos = pos;
                    this.sync();
                    return true;
                }
                // Tukar posisi dengan perangkat yang bersebelahan
                const dir = pos > d.pos ? 1 : -1;
                const neighbor = this.devices.find((x) => x.pos && x.uid !== id && (dir > 0 ? x.pos === d.pos + d.u : x.pos + x.u === d.pos));
                if (neighbor) {
                    if (dir > 0) {
                        neighbor.pos = d.pos;
                        d.pos = d.pos + neighbor.u;
                    } else {
                        d.pos = neighbor.pos;
                        neighbor.pos = d.pos + d.u;
                    }
                    this.sync();
                    return true;
                }
                return false;
            },

            move(id, dir) {
                const d = this.devices.find((x) => x.uid === id);
                if (d?.pos) this.setPos(id, d.pos + dir);
            },

            autoArrange() {
                const arranged = this.arrange(this.rack, this.devices);
                arranged.forEach((a, i) => (this.devices[i].pos = a.pos));
                this.flash('Perangkat disusun ulang: yang berat di bawah, jaringan di atas.');
                this.sync();
            },

            clearAll() {
                this.devices = [];
                this.selectedUid = null;
                this.sync();
            },

            select(id) {
                this.selectedUid = id;
                scene?.setSelected(id);
            },

            onRackChange() {
                const r = this.rack;
                const valid = this.devices.every((d) => d.pos && this.free(r, this.devices, d.pos, d.u, d.uid));
                if (!valid) {
                    const arranged = this.arrange(r, this.devices);
                    arranged.forEach((a, i) => (this.devices[i].pos = a.pos));
                }
                scene?.setRack(r);
                scene?.setView(this.view);
                this.sync();
            },

            useRack(slug) {
                this.rackSlug = slug;
            },

            applyScenario(key, rackSlug = null) {
                const s = this.scenarios[key];
                if (!s) return;
                this.devices = [];
                for (const k of s.devices) {
                    const d = this.makeDevice(k);
                    if (d) this.devices.push(d);
                }
                const slug = rackSlug ?? s.rack;
                const rack = this.racks.find((r) => r.slug === slug) ?? this.racks[0];
                this.arrange(rack, this.devices).forEach((a, i) => (this.devices[i].pos = a.pos));
                this.selectedUid = null;
                if (this.rackSlug === rack.slug) {
                    this.sync();
                } else {
                    this.rackSlug = rack.slug;
                }
            },

            setView(name) {
                this.view = name;
                scene?.setView(name);
            },

            // ---------------------------------------------------------- Sinkronisasi & simpan

            sync() {
                const a = this.analysis;
                const plain = this.devices.map((d) => ({
                    uid: d.uid, name: d.name, type: d.type, u: d.u, depth: d.depth, pos: d.pos,
                    status: a.per[d.uid]?.level ?? 'ok',
                    overflow: a.per[d.uid]?.overflow ?? 0,
                }));
                scene?.setDevices(plain, this.selectedUid);
                try {
                    localStorage.setItem(STORAGE_KEY, this.encode());
                } catch (e) {
                    /* penyimpanan lokal tidak tersedia */
                }
            },

            encode() {
                const payload = {
                    r: this.rackSlug,
                    d: this.devices.map((d) => (d.key === 'custom' ? [d.key, d.pos ?? 0, d.name, d.u, d.depth, d.weight, d.power] : [d.key, d.pos ?? 0])),
                };
                return btoa(unescape(encodeURIComponent(JSON.stringify(payload)))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
            },

            loadConfig(str) {
                try {
                    const json = decodeURIComponent(escape(atob(str.replace(/-/g, '+').replace(/_/g, '/'))));
                    const p = JSON.parse(json);
                    const rack = this.racks.find((r) => r.slug === p.r);
                    if (!rack || !Array.isArray(p.d)) return false;
                    this.devices = [];
                    for (const [key, pos, ...extra] of p.d) {
                        const d = this.makeDevice(key, extra.length ? extra : null);
                        if (!d) continue;
                        d.pos = pos && this.free(rack, this.devices, pos, d.u) ? pos : null;
                        this.devices.push(d);
                    }
                    for (const d of this.devices) if (!d.pos) d.pos = this.findSlot(rack, this.devices, d.u, NETWORK.includes(d.type));
                    this.rackSlug = rack.slug;
                    return true;
                } catch (e) {
                    return false;
                }
            },

            loadSaved() {
                try {
                    const saved = localStorage.getItem(STORAGE_KEY);
                    return saved ? this.loadConfig(saved) : false;
                } catch (e) {
                    return false;
                }
            },

            async share() {
                const url = `${location.origin}${location.pathname}?config=${this.encode()}`;
                try {
                    await navigator.clipboard.writeText(url);
                    this.flash('Link konfigurasi tersalin. Kirim ke tim atau teman Anda.');
                } catch (e) {
                    window.prompt('Salin link konfigurasi ini:', url);
                }
            },

            photo() {
                if (!scene) return;
                const a = document.createElement('a');
                a.href = scene.screenshot();
                a.download = `simulasi-${this.rack.sku.toLowerCase()}.png`;
                a.click();
            },

            flash(msg) {
                this.toast = msg;
                clearTimeout(this._t);
                this._t = setTimeout(() => (this.toast = ''), 3500);
            },

            // ---------------------------------------------------------- Keyboard

            onKey(e) {
                if (!this.selectedUid || ['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement?.tagName)) return;
                if (e.key === 'ArrowUp') this.move(this.selectedUid, 1), e.preventDefault();
                if (e.key === 'ArrowDown') this.move(this.selectedUid, -1), e.preventDefault();
                if (e.key === 'Delete') this.remove(this.selectedUid);
                if (e.key === 'Escape') this.select(null);
            },
        };
    });
}
