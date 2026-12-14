/*
 | Gambar panel depan (faceplate) perangkat 19" di canvas 2D, lalu dipakai
 | sebagai tekstur di Three.js. Lebar 1024 px = 482,6 mm (lebar standar 19").
 */

export const FACE_PX = 1024;
const EAR = 44; // telinga rack ±21 mm

const PALETTE = {
    server: ['#2b313a', '#191d23'],
    gpu: ['#30353d', '#1a1e24'],
    storage: ['#2c323a', '#1a1e24'],
    kvm: ['#2a2f36', '#1b1e23'],
    switch: ['#2d343d', '#1c2127'],
    router: ['#203149', '#131e2c'],
    patch: ['#262b31', '#181b20'],
    cable: ['#1e2227', '#14171b'],
    shelf: ['#14171b', '#0d0f12'],
    ups: ['#30343a', '#1c1f24'],
    pdu: ['#24282e', '#17191d'],
    fan: ['#22262c', '#16181c'],
    blank: ['#1f2328', '#16191d'],
    custom: ['#283440', '#18212a'],
};

const MONO = '"JetBrains Mono", ui-monospace, Consolas, monospace';

function rr(c, x, y, w, h, r) {
    c.beginPath();
    c.roundRect(x, y, w, h, r);
}

function label(c, text, x, y, size, color = '#9fb0c2', align = 'left') {
    c.fillStyle = color;
    c.font = `600 ${size}px ${MONO}`;
    c.textAlign = align;
    c.textBaseline = 'middle';
    c.fillText(text, x, y);
}

function vents(c, x, y, w, h) {
    c.fillStyle = '#0c0f13';
    for (let i = 0; x + i * 10 + 4 < x + w; i++) rr(c, x + i * 10, y, 4, h, 2), c.fill();
}

function led(c, x, y, color, r = 4) {
    c.fillStyle = color;
    c.beginPath();
    c.arc(x, y, r, 0, Math.PI * 2);
    c.fill();
}

function bays(c, x, y, w, h, rows, cols, big = false) {
    const cw = w / cols;
    const ch = h / rows;
    for (let r = 0; r < rows; r++) {
        for (let k = 0; k < cols; k++) {
            const bx = x + k * cw + 3;
            const by = y + r * ch + 3;
            rr(c, bx, by, cw - 6, ch - 6, 4);
            c.fillStyle = '#353d48';
            c.fill();
            rr(c, bx + 5, by + 5, cw - 16, ch - 16, 3);
            c.fillStyle = '#12161b';
            c.fill();
            if (big) {
                c.fillStyle = '#4a5462';
                c.fillRect(bx + 10, by + ch - 16, cw - 26, 4);
            }
            led(c, bx + cw - 12, by + 10, (k + r) % 5 === 0 ? '#f5a524' : '#37d67a', 3);
        }
    }
}

function rjPorts(c, x, y, cols, rows, pw, ph, gapX, gapY, groupEvery = 12, groupGap = 16) {
    for (let r = 0; r < rows; r++) {
        for (let k = 0; k < cols; k++) {
            const px = x + k * (pw + gapX) + Math.floor(k / groupEvery) * groupGap;
            const py = y + r * (ph + gapY);
            rr(c, px, py, pw, ph, 2);
            c.fillStyle = '#c3ccd5';
            c.fill();
            rr(c, px + 3, py + 3, pw - 6, ph - 6, 2);
            c.fillStyle = '#14181d';
            c.fill();
        }
    }
}

function controls(c, x, h, name) {
    const s = Math.max(14, Math.min(24, h * 0.2));
    label(c, name.toUpperCase().slice(0, 14), x, h * 0.32, s);
    c.strokeStyle = '#7d8a99';
    c.lineWidth = 3;
    c.beginPath();
    c.arc(x + 120, h * 0.66, Math.min(12, h * 0.13), 0, Math.PI * 2);
    c.stroke();
    led(c, x + 14, h * 0.66, '#37d67a', 5);
    led(c, x + 34, h * 0.66, '#3aa0ff', 5);
}

export function drawFaceplate(canvas, device) {
    const { type, u, name } = device;
    const w = FACE_PX;
    const h = canvas.height;
    const c = canvas.getContext('2d');
    const uh = h / u;
    const L = EAR + 14;
    const R = w - EAR - 14;

    const [top, bottom] = PALETTE[type] ?? PALETTE.custom;
    const g = c.createLinearGradient(0, 0, 0, h);
    g.addColorStop(0, top);
    g.addColorStop(1, bottom);
    c.fillStyle = g;
    c.fillRect(0, 0, w, h);

    // Telinga rack + lubang baut per U
    c.fillStyle = '#2f3741';
    c.fillRect(0, 0, EAR, h);
    c.fillRect(w - EAR, 0, EAR, h);
    for (let i = 0; i < u; i++) {
        for (const ex of [EAR / 2, w - EAR / 2]) {
            c.beginPath();
            c.arc(ex, uh * (i + 0.5), Math.min(8, uh * 0.11), 0, Math.PI * 2);
            c.fillStyle = '#0a0d10';
            c.fill();
            c.strokeStyle = '#6b7684';
            c.lineWidth = 2;
            c.stroke();
        }
    }

    switch (type) {
        case 'server': {
            vents(c, L, 10, 70, h - 20);
            bays(c, L + 86, 8, R - 190 - (L + 86), h - 16, u === 1 ? 1 : 2, u === 1 ? 10 : 12);
            controls(c, R - 150, h, name.replace(/\s*\d+U$/, '') || 'SERVER');
            break;
        }
        case 'gpu': {
            bays(c, L + 4, 6, R - L - 8, uh - 10, 1, 8, true);
            // Gril honeycomb untuk aliran udara GPU
            const gy = uh + 6;
            const gh = h - gy - uh * 0.55;
            c.fillStyle = '#272d35';
            rr(c, L + 4, gy, R - L - 8, gh, 6);
            c.fill();
            c.fillStyle = '#090b0e';
            const r = 9;
            for (let row = 0, yy = gy + r + 4; yy < gy + gh - r; row++, yy += r * 1.6) {
                for (let xx = L + 14 + (row % 2) * r; xx < R - 14; xx += r * 1.85) {
                    c.beginPath();
                    for (let i = 0; i < 6; i++) {
                        const a = (Math.PI / 3) * i + Math.PI / 6;
                        c.lineTo(xx + Math.cos(a) * (r - 2), yy + Math.sin(a) * (r - 2));
                    }
                    c.fill();
                }
            }
            label(c, 'GPU · AI ACCELERATOR', L + 10, h - uh * 0.28, Math.min(26, uh * 0.3), '#f9a532');
            led(c, R - 30, h - uh * 0.28, '#37d67a', 6);
            led(c, R - 55, h - uh * 0.28, '#3aa0ff', 6);
            break;
        }
        case 'storage': {
            bays(c, L + 4, 8, R - 120 - L, h - 16, u === 1 ? 1 : Math.round(u * 1.5), 4, true);
            label(c, 'NAS', R - 100, h * 0.3, Math.min(24, uh * 0.26));
            led(c, R - 92, h * 0.65, '#37d67a', 5);
            led(c, R - 72, h * 0.65, '#3aa0ff', 5);
            break;
        }
        case 'kvm': {
            for (const hx of [L + 6, R - 22]) rr(c, hx, 8, 16, h - 16, 6), (c.fillStyle = '#56606d'), c.fill();
            c.fillStyle = '#11151a';
            c.fillRect(L + 40, h * 0.5 - 2, R - L - 80, 4);
            label(c, 'KVM CONSOLE 17"', w / 2, h * 0.28, Math.min(22, h * 0.22), '#9fb0c2', 'center');
            led(c, R - 60, h * 0.72, '#37d67a', 5);
            break;
        }
        case 'switch': {
            const rows = Math.min(2 * u, 4);
            const ph = Math.min(24, (h - 34) / rows - 6);
            rjPorts(c, L + 70, 24, 24, rows, 26, ph, 5, 6, 12, 18);
            for (let k = 0; k < 24; k++) {
                led(c, L + 83 + k * 31 + Math.floor(k / 12) * 18, 14, k % 7 === 3 ? '#f5a524' : '#37d67a', 3);
            }
            // Port SFP uplink
            for (let k = 0; k < 4; k++) {
                rr(c, R - 112 + (k % 2) * 52, 24 + Math.floor(k / 2) * (ph + 6), 44, ph, 2);
                c.fillStyle = '#0b0e11';
                c.fill();
                c.strokeStyle = '#7d8a99';
                c.lineWidth = 2;
                c.stroke();
            }
            label(c, 'SW', L + 8, h * 0.5, 22);
            break;
        }
        case 'router': {
            label(c, 'FIREWALL', L + 12, h * 0.5, Math.min(24, h * 0.24), '#8fc4ff');
            rjPorts(c, L + 230, h * 0.5 - 13, 8, 1, 28, 26, 7, 0);
            for (let k = 0; k < 8; k++) led(c, L + 244 + k * 35, h * 0.5 - 22, '#37d67a', 3);
            rr(c, L + 560, h * 0.5 - 10, 30, 20, 3);
            c.fillStyle = '#0b0e11';
            c.fill();
            led(c, R - 40, h * 0.5, '#3aa0ff', 6);
            led(c, R - 64, h * 0.5, '#37d67a', 6);
            break;
        }
        case 'patch': {
            c.fillStyle = '#e6ebf0';
            rr(c, L + 30, 8, R - L - 60, Math.max(10, h * 0.13), 2);
            c.fill();
            const pw = 30;
            const startX = L + 60;
            for (let k = 0; k < 24; k++) {
                const px = startX + k * (pw + 6) + Math.floor(k / 6) * 22;
                rr(c, px, h * 0.36, pw, Math.min(28, h * 0.32), 3);
                c.fillStyle = '#dfe5eb';
                c.fill();
                rr(c, px + 4, h * 0.36 + 4, pw - 8, Math.min(28, h * 0.32) - 8, 2);
                c.fillStyle = '#15191e';
                c.fill();
                label(c, String(k + 1), px + pw / 2, h * 0.84, Math.max(10, Math.min(13, h * 0.13)), '#8d9aa8', 'center');
            }
            break;
        }
        case 'cable': {
            c.strokeStyle = '#4b5563';
            c.lineWidth = 9;
            c.lineCap = 'round';
            for (let k = 0; k < 5; k++) {
                const x = L + (k + 0.5) * ((R - L) / 5);
                c.beginPath();
                c.moveTo(x - 34, 10);
                c.lineTo(x - 34, h - 26);
                c.quadraticCurveTo(x - 34, h - 12, x - 20, h - 12);
                c.lineTo(x + 20, h - 12);
                c.quadraticCurveTo(x + 34, h - 12, x + 34, h - 26);
                c.lineTo(x + 34, 10);
                c.stroke();
            }
            break;
        }
        case 'shelf': {
            c.fillStyle = '#0a0c0f';
            c.fillRect(EAR, 0, w - EAR * 2, h);
            // Bibir shelf di U paling bawah
            c.fillStyle = '#3d4651';
            c.fillRect(EAR, h - uh * 0.42, w - EAR * 2, uh * 0.42);
            // Perangkat NVR di atas shelf
            rr(c, L + 150, h - uh - uh * 0.75, R - L - 300, uh * 1.1, 6);
            c.fillStyle = '#262c34';
            c.fill();
            label(c, 'NVR · 16 CH', L + 175, h - uh - uh * 0.2, Math.min(22, uh * 0.3));
            led(c, R - 190, h - uh - uh * 0.2, '#37d67a', 5);
            led(c, R - 170, h - uh - uh * 0.2, '#f5a524', 5);
            break;
        }
        case 'ups': {
            vents(c, L, 10, 160, h - 20);
            const lw = 280;
            const lh = Math.min(uh * 0.9, h * 0.42);
            const lx = w / 2 - lw / 2;
            const ly = h * 0.5 - lh / 2;
            const lg = c.createLinearGradient(lx, ly, lx, ly + lh);
            lg.addColorStop(0, '#1d8fa9');
            lg.addColorStop(1, '#0f5c6f');
            rr(c, lx, ly, lw, lh, 8);
            c.fillStyle = lg;
            c.fill();
            label(c, '230V  ·  100%', lx + lw / 2, ly + lh * 0.38, Math.min(24, lh * 0.3), '#d4fbff', 'center');
            c.fillStyle = '#d4fbff';
            c.fillRect(lx + 40, ly + lh * 0.66, (lw - 80) * 0.85, Math.max(4, lh * 0.08));
            for (let k = 0; k < 3; k++) {
                c.beginPath();
                c.arc(lx + lw + 40 + k * 40, h * 0.5, 11, 0, Math.PI * 2);
                c.fillStyle = k === 0 ? '#d94d4d' : '#4b5563';
                c.fill();
            }
            label(c, 'UPS', R - 70, h * 0.5, Math.min(26, uh * 0.3));
            break;
        }
        case 'pdu': {
            rr(c, L + 6, h * 0.25, 40, h * 0.5, 4);
            c.fillStyle = '#c0392b';
            c.fill();
            led(c, L + 64, h * 0.5, '#ff5a4f', 5);
            for (let k = 0; k < 8; k++) {
                const sx = L + 100 + k * 98;
                rr(c, sx, h * 0.18, 76, h * 0.64, 10);
                c.fillStyle = '#323a45';
                c.fill();
                c.fillStyle = '#0b0d10';
                for (const [dx, dy] of [[24, 0.42], [52, 0.42], [38, 0.66]]) {
                    c.beginPath();
                    c.arc(sx + dx, h * dy, 5, 0, Math.PI * 2);
                    c.fill();
                }
            }
            break;
        }
        case 'fan': {
            const d = Math.min(h - 14, 150);
            for (let k = 0; k < 4; k++) {
                const cx = L + 140 + k * ((R - L - 280) / 3);
                const cy = h / 2;
                c.fillStyle = '#0a0c0f';
                c.beginPath();
                c.arc(cx, cy, d / 2, 0, Math.PI * 2);
                c.fill();
                c.strokeStyle = '#46505c';
                c.lineWidth = 2;
                for (let r = d / 2; r > 6; r -= 9) {
                    c.beginPath();
                    c.arc(cx, cy, r, 0, Math.PI * 2);
                    c.stroke();
                }
                c.beginPath();
                c.moveTo(cx - d / 2, cy);
                c.lineTo(cx + d / 2, cy);
                c.moveTo(cx, cy - d / 2);
                c.lineTo(cx, cy + d / 2);
                c.stroke();
            }
            label(c, '24°C', R - 40, h / 2, 18, '#7fe0a8', 'center');
            break;
        }
        case 'blank': {
            c.fillStyle = 'rgba(255,255,255,.035)';
            for (let y = 12; y < h - 8; y += 14) c.fillRect(L, y, R - L, 4);
            break;
        }
        default: {
            label(c, (name || 'PERANGKAT').toUpperCase().slice(0, 28), w / 2, h / 2, Math.min(30, uh * 0.32), '#c7d4e1', 'center');
            led(c, R - 30, h / 2, '#37d67a', 6);
            led(c, R - 52, h / 2, '#3aa0ff', 6);
        }
    }

    // Garis bevel atas/bawah per unit
    c.fillStyle = 'rgba(255,255,255,.09)';
    c.fillRect(0, 0, w, 2);
    c.fillStyle = 'rgba(0,0,0,.55)';
    c.fillRect(0, h - 3, w, 3);
}
