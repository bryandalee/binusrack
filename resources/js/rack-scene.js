import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { drawFaceplate, FACE_PX } from './rack-faceplates.js';

/*
 | Scene Three.js untuk Simulasi Rack 3D.
 | Satuan: 1 unit = 1 meter. Sumbu: x = lebar, y = tinggi, z = kedalaman (depan = +z).
 */

const MM = 0.001;
const U = 44.45 * MM; // 1U = 44,45 mm
const FACE_W = 482.6 * MM; // lebar panel 19"
const BODY_W = 440 * MM; // lebar bodi perangkat
const RAIL_X = 0.2325; // jarak tengah lubang rel ke sumbu (465 mm / 2)
const BG = 0xe6ebf0;
const ACTIVE = ['server', 'gpu', 'storage', 'kvm', 'switch', 'router', 'ups', 'fan', 'shelf', 'custom'];
const OUTLINE = { selected: 0x1c8ad9, error: 0xe5484d, warn: 0xf5a524 };

const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

export class RackScene {
    constructor(container, callbacks = {}) {
        this.container = container;
        this.cb = callbacks;
        this.texCache = new Map();
        this.pickables = [];
        this.leds = [];
        this.panelMats = [];
        this.devicesData = [];
        this.selectedUid = null;
        this.doorAngle = -1.9;
        this.doorTarget = -1.9;
        this.xray = false;

        const renderer = new THREE.WebGLRenderer({ antialias: true, preserveDrawingBuffer: true });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.05;
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.domElement.style.display = 'block';
        renderer.domElement.style.outline = 'none';
        container.appendChild(renderer.domElement);
        this.renderer = renderer;
        this.maxAniso = renderer.capabilities.getMaxAnisotropy();

        const scene = new THREE.Scene();
        scene.background = new THREE.Color(BG);
        scene.fog = new THREE.Fog(BG, 6.5, 15);
        const pmrem = new THREE.PMREMGenerator(renderer);
        scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
        this.scene = scene;

        this.camera = new THREE.PerspectiveCamera(34, 1, 0.05, 60);
        this.camera.position.set(2.4, 1.6, 3);

        const controls = new OrbitControls(this.camera, renderer.domElement);
        controls.enableDamping = true;
        controls.dampingFactor = 0.08;
        controls.minDistance = 0.6;
        controls.maxDistance = 9;
        controls.maxPolarAngle = Math.PI * 0.495;
        controls.screenSpacePanning = true;
        this.controls = controls;

        scene.add(new THREE.HemisphereLight(0xffffff, 0x8e9aa6, 0.55));
        const key = new THREE.DirectionalLight(0xffffff, 1.5);
        key.position.set(2.6, 5.5, 3.8);
        key.castShadow = true;
        key.shadow.mapSize.set(2048, 2048);
        Object.assign(key.shadow.camera, { left: -3, right: 3, top: 4, bottom: -1.5, near: 0.5, far: 16 });
        key.shadow.bias = -0.0004;
        key.shadow.normalBias = 0.02;
        scene.add(key);
        const rim = new THREE.DirectionalLight(0xcfe4ff, 0.55);
        rim.position.set(-3, 3, -3.5);
        scene.add(rim);

        scene.add(this.makeFloor());
        this.envGroup = new THREE.Group();
        this.rackGroup = new THREE.Group();
        this.deviceGroup = new THREE.Group();
        scene.add(this.envGroup, this.rackGroup, this.deviceGroup);

        this.raycaster = new THREE.Raycaster();
        this.pointer = new THREE.Vector2();
        this.bindEvents();

        this.resizeObserver = new ResizeObserver(() => this.resize());
        this.resizeObserver.observe(container);
        this.resize();

        this.clock = new THREE.Clock();
        renderer.setAnimationLoop(() => this.tick());
    }

    // ------------------------------------------------------------------ Lingkungan

    canvasTexture(w, h, draw, { srgb = true, repeat = null } = {}) {
        const c = document.createElement('canvas');
        c.width = w;
        c.height = h;
        draw(c.getContext('2d'), w, h);
        const t = new THREE.CanvasTexture(c);
        if (srgb) t.colorSpace = THREE.SRGBColorSpace;
        t.anisotropy = this.maxAniso;
        if (repeat) {
            t.wrapS = t.wrapT = THREE.RepeatWrapping;
            t.repeat.set(...repeat);
        }
        return t;
    }

    makeFloor() {
        // Lantai raised floor data center: ubin 600 × 600 mm
        const size = 24;
        const tex = this.canvasTexture(256, 256, (c, w, h) => {
            c.fillStyle = '#dde3e9';
            c.fillRect(0, 0, w, h);
            c.fillStyle = '#c4ccd4';
            c.fillRect(0, 0, w, 3);
            c.fillRect(0, 0, 3, h);
            c.fillStyle = '#eef2f5';
            c.fillRect(3, 3, w - 6, 2);
        }, { repeat: [size / 0.6, size / 0.6] });
        const floor = new THREE.Mesh(
            new THREE.PlaneGeometry(size, size),
            new THREE.MeshStandardMaterial({ map: tex, roughness: 0.85, metalness: 0.05 }),
        );
        floor.rotation.x = -Math.PI / 2;
        floor.receiveShadow = true;
        return floor;
    }

    perforatedTile() {
        return this.canvasTexture(256, 256, (c, w, h) => {
            c.fillStyle = '#cfd6dd';
            c.fillRect(0, 0, w, h);
            c.fillStyle = '#9aa5b0';
            for (let y = 22; y < h - 14; y += 14) for (let x = 22; x < w - 14; x += 14) c.beginPath(), c.arc(x, y, 4, 0, Math.PI * 2), c.fill();
            c.fillStyle = '#b4bdc6';
            c.fillRect(0, 0, w, 4);
            c.fillRect(0, 0, 4, h);
        });
    }

    hexAlpha(repeatX, repeatY) {
        // alphaMap: putih = logam, hitam = lubang heksagonal
        return this.canvasTexture(64, 56, (c, w, h) => {
            c.fillStyle = '#fff';
            c.fillRect(0, 0, w, h);
            c.fillStyle = '#000';
            const r = 12;
            for (const [cx, cy] of [[w / 2, h / 2], [0, 0], [w, 0], [0, h], [w, h]]) {
                c.beginPath();
                for (let i = 0; i < 6; i++) {
                    const a = (Math.PI / 3) * i;
                    c.lineTo(cx + Math.cos(a) * r, cy + Math.sin(a) * r);
                }
                c.fill();
            }
        }, { srgb: false, repeat: [repeatX, repeatY] });
    }

    railTexture(units) {
        // Rel 19" berlapis zinc: lubang kotak 3 per U + nomor U
        const pxU = 48;
        return this.canvasTexture(64, units * pxU, (c, w, h) => {
            const g = c.createLinearGradient(0, 0, w, 0);
            g.addColorStop(0, '#c9d0d7');
            g.addColorStop(1, '#a9b2bb');
            c.fillStyle = g;
            c.fillRect(0, 0, w, h);
            for (let i = 0; i < units; i++) {
                const top = h - (i + 1) * pxU;
                c.fillStyle = '#7c8792';
                c.fillRect(0, top, w, 1);
                c.fillStyle = '#1c2026';
                for (const f of [0.143, 0.5, 0.857]) c.fillRect(38, top + pxU * (1 - f) - 5, 11, 10);
                c.fillStyle = '#2b3138';
                c.font = '700 15px "JetBrains Mono", monospace';
                c.textAlign = 'center';
                c.textBaseline = 'middle';
                c.fillText(String(i + 1), 17, top + pxU / 2);
            }
        });
    }

    // ------------------------------------------------------------------ Rack

    clearGroup(group) {
        group.traverse((o) => {
            if (o.isMesh || o.isLineSegments) {
                o.geometry?.dispose();
                const mats = Array.isArray(o.material) ? o.material : [o.material];
                mats.forEach((m) => {
                    if (m.alphaMap) m.alphaMap.dispose();
                    if (m.userData.ownMap) m.map?.dispose();
                    m.dispose();
                });
            }
        });
        group.clear();
    }

    box(w, h, d, mat, x, y, z, { cast = true, receive = true } = {}) {
        const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), mat);
        m.position.set(x, y, z);
        m.castShadow = cast;
        m.receiveShadow = receive;
        return m;
    }

    setRack(spec) {
        this.spec = spec;
        this.clearGroup(this.rackGroup);
        this.clearGroup(this.envGroup);
        this.panelMats = [];
        this.door = null;

        const type = spec.type;
        const W = spec.width * MM;
        const plinth = type === 'wallmount' ? 0.035 : type.startsWith('open') ? 0.06 : 0.1;
        const top = type === 'wallmount' ? 0.035 : 0.06;
        const H = plinth + spec.units * U + top;
        const usable = spec.usableDepth * MM;
        let D = spec.depth * MM;
        if (type === 'open4') D = usable + 0.1;
        const railZ = type === 'open2' ? 0.03 : D / 2 - (type === 'wallmount' ? 0.055 : 0.075);
        const baseY = type === 'wallmount' ? 0.85 : 0;
        this.L = { W, D, H, plinth, top, usable, railZ, baseY, units: spec.units, type };

        this.rackGroup.position.y = baseY;
        this.deviceGroup.position.y = baseY;

        const frame = new THREE.MeshStandardMaterial({ color: 0x1a1e23, metalness: 0.5, roughness: 0.5 });
        const dark = new THREE.MeshStandardMaterial({ color: 0x101316, metalness: 0.4, roughness: 0.6 });
        const chrome = new THREE.MeshStandardMaterial({ color: 0xd5dbe1, metalness: 0.95, roughness: 0.2 });
        const g = this.rackGroup;
        const innerH = H - plinth - top;

        if (type === 'close' || type === 'wallmount') {
            const post = 0.035;
            for (const x of [-W / 2 + post / 2, W / 2 - post / 2]) {
                for (const z of [D / 2 - post / 2, -D / 2 + post / 2]) g.add(this.box(post, H, post, frame, x, H / 2, z));
            }
            g.add(this.box(W, top, D, frame, 0, H - top / 2, 0));
            if (type === 'close') {
                g.add(this.box(W - 0.03, plinth * 0.55, D - 0.03, dark, 0, plinth * 0.45 + plinth * 0.275, 0));
                for (const x of [-W / 2 + 0.07, W / 2 - 0.07]) {
                    for (const z of [D / 2 - 0.08, -D / 2 + 0.08]) {
                        const wheel = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.025, 0.02, 20), dark);
                        wheel.rotation.z = Math.PI / 2;
                        wheel.position.set(x, 0.025, z);
                        wheel.castShadow = true;
                        g.add(wheel);
                    }
                }
                // Kipas di atap
                for (const x of [-0.12, 0.12]) {
                    const fan = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, 0.004, 28), dark);
                    fan.position.set(x, H + 0.002, -D * 0.15);
                    g.add(fan);
                }
            } else {
                g.add(this.box(W, plinth, D, frame, 0, plinth / 2, 0));
            }

            // Panel samping (bisa transparan dengan mode X-Ray)
            const side = new THREE.MeshStandardMaterial({ color: 0x1d2228, metalness: 0.45, roughness: 0.55, transparent: true });
            this.panelMats.push(side);
            for (const x of [-W / 2 + 0.006, W / 2 - 0.006]) g.add(this.box(0.012, innerH, D - 0.07, side, x, plinth + innerH / 2, 0));

            // Bagian belakang: dinding (wallmount) atau pintu perforated (close rack)
            if (type === 'wallmount') {
                g.add(this.box(W - 0.07, innerH, 0.012, side, 0, plinth + innerH / 2, -D / 2 + 0.006));
                const wall = new THREE.Mesh(new THREE.PlaneGeometry(6, 3.2), new THREE.MeshStandardMaterial({ color: 0xd3dbe3, roughness: 0.95 }));
                wall.position.set(0, 1.6, -D / 2 - 0.002);
                wall.receiveShadow = true;
                const skirting = new THREE.Mesh(new THREE.BoxGeometry(6, 0.1, 0.015), new THREE.MeshStandardMaterial({ color: 0xa9b4bf, roughness: 0.7 }));
                skirting.position.set(0, 0.05, -D / 2 + 0.006);
                this.envGroup.add(wall, skirting);
            } else {
                const rear = new THREE.MeshStandardMaterial({
                    color: 0x1a1e23, metalness: 0.5, roughness: 0.5, transparent: true, alphaTest: 0.5, side: THREE.DoubleSide,
                    alphaMap: this.hexAlpha((W - 0.07) / 0.03, innerH / 0.026),
                });
                this.panelMats.push(rear);
                g.add(this.box(W - 0.07, innerH, 0.01, rear, 0, plinth + innerH / 2, -D / 2 + 0.01, { cast: false }));
            }

            // Pintu depan berengsel di sisi kiri
            const pivot = new THREE.Group();
            pivot.position.set(-W / 2, plinth, D / 2);
            const dw = W;
            const stile = 0.045;
            if (spec.door === 'glass') {
                const glass = new THREE.MeshPhysicalMaterial({ color: 0x9fc3d6, metalness: 0, roughness: 0.06, transparent: true, opacity: 0.22, side: THREE.DoubleSide, depthWrite: false });
                this.panelMats.push(glass);
                pivot.add(this.box(dw - stile * 2, innerH - stile * 2, 0.006, glass, dw / 2, innerH / 2, 0.01, { cast: false }));
            } else {
                const perf = new THREE.MeshStandardMaterial({
                    color: 0x1a1e23, metalness: 0.5, roughness: 0.5, transparent: true, alphaTest: 0.5, side: THREE.DoubleSide,
                    alphaMap: this.hexAlpha((dw - stile * 2) / 0.03, (innerH - stile * 2) / 0.026),
                });
                this.panelMats.push(perf);
                pivot.add(this.box(dw - stile * 2, innerH - stile * 2, 0.008, perf, dw / 2, innerH / 2, 0.01, { cast: false }));
            }
            pivot.add(this.box(stile, innerH, 0.02, frame, stile / 2, innerH / 2, 0.01));
            pivot.add(this.box(stile, innerH, 0.02, frame, dw - stile / 2, innerH / 2, 0.01));
            pivot.add(this.box(dw, stile, 0.02, frame, dw / 2, stile / 2, 0.01));
            pivot.add(this.box(dw, stile, 0.02, frame, dw / 2, innerH - stile / 2, 0.01));
            pivot.add(this.box(0.022, 0.16, 0.03, chrome, dw - 0.03, innerH * 0.55, 0.035));
            g.add(pivot);
            this.door = pivot;
        } else if (type === 'open4') {
            for (const x of [-(RAIL_X + 0.035), RAIL_X + 0.035]) {
                for (const z of [railZ - 0.02, railZ - usable - 0.02]) g.add(this.box(0.04, H, 0.04, frame, x, H / 2, z));
                g.add(this.box(0.04, 0.04, usable + 0.04, frame, x, H - 0.02, railZ - usable / 2 - 0.02));
                g.add(this.box(0.09, 0.03, usable + 0.25, frame, x, 0.015, railZ - usable / 2 - 0.02));
            }
            g.add(this.box((RAIL_X + 0.055) * 2, 0.04, 0.04, frame, 0, H - 0.02, railZ - 0.02));
        } else {
            // 2-post (relay rack)
            for (const x of [-(RAIL_X + 0.035), RAIL_X + 0.035]) g.add(this.box(0.05, H, 0.05, frame, x, H / 2, railZ - 0.025));
            g.add(this.box((RAIL_X + 0.06) * 2, 0.05, 0.05, frame, 0, H - 0.025, railZ - 0.025));
            g.add(this.box((RAIL_X + 0.12) * 2, 0.015, 0.38, frame, 0, 0.0075, railZ - 0.025));
        }

        // Rel 19" dengan penanda U (depan, dan belakang di posisi ruang pasang)
        const railTex = this.railTexture(spec.units);
        const railFront = new THREE.MeshStandardMaterial({ map: railTex, metalness: 0.7, roughness: 0.35 });
        railFront.userData.ownMap = true;
        const railSide = new THREE.MeshStandardMaterial({ color: 0xaeb6be, metalness: 0.8, roughness: 0.35 });
        const railH = spec.units * U;
        const zs = type === 'open2' ? [railZ - 0.01] : [railZ - 0.01, railZ - usable];
        for (const z of zs) {
            for (const x of [-RAIL_X, RAIL_X]) {
                const rail = new THREE.Mesh(new THREE.BoxGeometry(0.018, railH, 0.02), [railSide, railSide, railSide, railSide, railFront, railSide]);
                rail.position.set(x, plinth + railH / 2, z);
                rail.castShadow = true;
                g.add(rail);
            }
        }

        // Ubin perforated di depan rack (cold aisle)
        if (type !== 'wallmount') {
            const tile = new THREE.MeshStandardMaterial({ map: this.perforatedTile(), roughness: 0.8 });
            tile.userData.ownMap = true;
            for (const x of [-0.3, 0.3]) {
                for (const z of [D / 2 + 0.35, D / 2 + 0.95]) {
                    const t = new THREE.Mesh(new THREE.PlaneGeometry(0.6, 0.6), tile);
                    t.rotation.x = -Math.PI / 2;
                    t.position.set(x, 0.001, z);
                    t.receiveShadow = true;
                    this.envGroup.add(t);
                }
            }
        }

        this.setXray(this.xray);
        if (this.devicesData.length) this.setDevices(this.devicesData, this.selectedUid);
    }

    // ------------------------------------------------------------------ Perangkat

    faceTexture(d) {
        const key = `${d.type}|${d.u}|${d.name}`;
        if (!this.texCache.has(key)) {
            const h = Math.max(48, Math.round((FACE_PX * d.u * 44.45) / 482.6));
            this.texCache.set(key, this.canvasTexture(FACE_PX, h, (c) => drawFaceplate(c.canvas, d)));
        }
        return this.texCache.get(key);
    }

    setDevices(devices, selectedUid = null) {
        this.devicesData = devices;
        this.selectedUid = selectedUid;
        if (!this.L) return;
        this.clearGroup(this.deviceGroup);
        this.pickables = [];
        this.leds = [];
        const L = this.L;
        let stackY = 0;

        for (const d of devices) {
            const h = d.u * U - 0.0012;
            const depth = Math.max(d.depth * MM, 0.012);
            const g = new THREE.Group();
            g.userData = { uid: d.uid, placed: !!d.pos, u: d.u, pos: d.pos, h };

            const body = new THREE.MeshStandardMaterial({ color: 0x2a3038, metalness: 0.55, roughness: 0.42 });
            if (d.status === 'error') {
                body.color.set(0x8f1d25);
                body.emissive.set(0x40070b);
            }
            const edge = new THREE.MeshStandardMaterial({ color: 0x20252c, metalness: 0.5, roughness: 0.5 });
            const face = new THREE.MeshStandardMaterial({ map: this.faceTexture(d), metalness: 0.3, roughness: 0.55 });
            if (d.status === 'error') face.emissive.set(0x2a0306);

            const bodyMesh = this.box(BODY_W, h, depth, body, 0, h / 2, L.railZ - depth / 2);
            const faceMesh = new THREE.Mesh(new THREE.BoxGeometry(FACE_W, h, 0.004), [edge, edge, edge, edge, face, edge]);
            faceMesh.position.set(0, h / 2, L.railZ + 0.002);
            faceMesh.castShadow = true;
            g.add(bodyMesh, faceMesh);
            bodyMesh.userData.uid = faceMesh.userData.uid = d.uid;
            this.pickables.push(bodyMesh, faceMesh);

            if (ACTIVE.includes(d.type)) {
                const colors = [0x22e07a, 0x2f9bff, 0xffb020];
                for (let i = 0; i < 3; i++) {
                    const led = new THREE.Mesh(new THREE.BoxGeometry(0.004, 0.004, 0.002), new THREE.MeshBasicMaterial({ color: colors[i] }));
                    led.position.set(FACE_W / 2 - 0.035 - i * 0.009, h - Math.min(0.012, h * 0.3), L.railZ + 0.0052);
                    g.add(led);
                    this.leds.push({ mesh: led, phase: Math.random() * 10, speed: 2 + Math.random() * 9, steady: i === 0 });
                }
            }

            // Bagian yang menonjol melewati ruang pasang ditandai merah transparan
            if (d.overflow > 0 && d.pos) {
                const over = d.overflow * MM;
                const warnMat = new THREE.MeshBasicMaterial({ color: 0xff3344, transparent: true, opacity: 0.32, depthWrite: false });
                g.add(this.box(BODY_W + 0.012, h + 0.006, over, warnMat, 0, h / 2, L.railZ - L.usable - over / 2, { cast: false, receive: false }));
            }

            const state = d.uid === selectedUid ? 'selected' : d.status !== 'ok' ? d.status : null;
            if (state) {
                const geo = new THREE.EdgesGeometry(new THREE.BoxGeometry(FACE_W + 0.008, h + 0.004, depth + 0.012));
                const line = new THREE.LineSegments(geo, new THREE.LineBasicMaterial({ color: OUTLINE[state] }));
                line.position.set(0, h / 2, L.railZ - depth / 2 + 0.004);
                g.add(line);
            }

            if (d.pos) {
                g.position.set(0, L.plinth + (d.pos - 1) * U, 0);
            } else {
                // Perangkat yang tidak kebagian slot diletakkan di lantai di samping rack
                g.position.set(L.W / 2 + 0.45, stackY - L.baseY, 0.15);
                g.rotation.y = -0.3;
                stackY += h + 0.01;
            }
            this.deviceGroup.add(g);
        }
    }

    setSelected(uid) {
        this.setDevices(this.devicesData, uid);
    }

    setDoor(open) {
        this.doorTarget = open ? -1.9 : 0;
    }

    setXray(on) {
        this.xray = on;
        for (const m of this.panelMats) {
            const isGlass = m.isMeshPhysicalMaterial;
            m.opacity = on ? (isGlass ? 0.08 : 0.14) : isGlass ? 0.22 : 1;
            m.alphaTest = on ? 0 : m.alphaMap ? 0.5 : 0;
            m.depthWrite = !on && !isGlass;
            m.needsUpdate = true;
        }
    }

    // ------------------------------------------------------------------ Kamera

    viewFor(name) {
        const L = this.L;
        const target = new THREE.Vector3(0, L.baseY + L.H / 2, L.type === 'open2' ? -0.1 : 0);
        const fov = THREE.MathUtils.degToRad(this.camera.fov);
        const aspect = Math.max(this.camera.aspect, 0.45);
        let dist = (Math.max(L.H, 0.7) / 2 / Math.tan(fov / 2)) * 1.18 + L.D * 0.35;
        if (aspect < 1.1) dist *= 1.1 / aspect;
        const dirs = {
            iso: [1, 0.42, 1.25],
            front: [0, 0.1, 1],
            side: [1, 0.12, 0.001],
            back: [0.0001, 0.1, -1],
            top: [0.001, 1, 0.55],
        };
        const dir = new THREE.Vector3(...(dirs[name] ?? dirs.iso)).normalize();
        return { target, position: target.clone().add(dir.multiplyScalar(dist)) };
    }

    setView(name, animate = true) {
        if (!this.L) return;
        const to = this.viewFor(name);
        if (!animate || reducedMotion) {
            this.camera.position.copy(to.position);
            this.controls.target.copy(to.target);
            this.tween = null;
            return;
        }
        this.tween = {
            fromPos: this.camera.position.clone(),
            fromTarget: this.controls.target.clone(),
            toPos: to.position,
            toTarget: to.target,
            t: 0,
        };
    }

    screenshot() {
        this.renderer.render(this.scene, this.camera);
        return this.renderer.domElement.toDataURL('image/png');
    }

    // ------------------------------------------------------------------ Interaksi

    bindEvents() {
        const el = this.renderer.domElement;
        el.addEventListener('pointerdown', (e) => this.onDown(e));
        el.addEventListener('pointermove', (e) => this.onMove(e));
        el.addEventListener('pointerup', (e) => this.onUp(e));
        el.addEventListener('pointerleave', () => {
            if (!this.drag) this.cb.onHover?.(null);
        });
    }

    pick(e) {
        const rect = this.renderer.domElement.getBoundingClientRect();
        this.pointer.set(((e.clientX - rect.left) / rect.width) * 2 - 1, -((e.clientY - rect.top) / rect.height) * 2 + 1);
        this.raycaster.setFromCamera(this.pointer, this.camera);
        const hit = this.raycaster.intersectObjects(this.pickables, false)[0];
        if (!hit) return null;
        return { uid: hit.object.userData.uid, point: hit.point, group: hit.object.parent };
    }

    onDown(e) {
        this.downAt = [e.clientX, e.clientY];
        const hit = this.pick(e);
        if (hit && hit.group.userData.placed) {
            const ud = hit.group.userData;
            const L = this.L;
            const camDir = new THREE.Vector3(this.camera.position.x, 0, this.camera.position.z - L.railZ);
            if (camDir.lengthSq() < 1e-4) camDir.set(0, 0, 1);
            camDir.normalize();
            this.dragPlane = new THREE.Plane().setFromNormalAndCoplanarPoint(camDir, new THREE.Vector3(0, 0, L.railZ));
            this.drag = {
                uid: ud.uid,
                u: ud.u,
                pos: ud.pos,
                offset: hit.point.y - L.baseY - (L.plinth + (ud.pos - 1) * U),
                moved: false,
            };
            this.controls.enabled = false;
            this.renderer.domElement.setPointerCapture(e.pointerId);
            this.renderer.domElement.style.cursor = 'grabbing';
        }
    }

    onMove(e) {
        if (this.drag) {
            const rect = this.renderer.domElement.getBoundingClientRect();
            this.pointer.set(((e.clientX - rect.left) / rect.width) * 2 - 1, -((e.clientY - rect.top) / rect.height) * 2 + 1);
            this.raycaster.setFromCamera(this.pointer, this.camera);
            const p = new THREE.Vector3();
            if (this.raycaster.ray.intersectPlane(this.dragPlane, p)) {
                const L = this.L;
                const bottom = p.y - L.baseY - this.drag.offset - L.plinth;
                const pos = THREE.MathUtils.clamp(Math.round(bottom / U) + 1, 1, L.units - this.drag.u + 1);
                if (pos !== this.drag.pos) {
                    this.drag.moved = true;
                    if (this.cb.onMove?.(this.drag.uid, pos) !== false) this.drag.pos = pos;
                }
            }
            this.emitHover(this.drag.uid);
            return;
        }
        const hit = this.pick(e);
        this.renderer.domElement.style.cursor = hit ? (hit.group.userData.placed ? 'grab' : 'pointer') : 'default';
        this.emitHover(hit?.uid ?? null);
    }

    onUp(e) {
        const moved = this.downAt ? Math.hypot(e.clientX - this.downAt[0], e.clientY - this.downAt[1]) : 0;
        if (this.drag) {
            this.controls.enabled = true;
            this.renderer.domElement.releasePointerCapture?.(e.pointerId);
            this.renderer.domElement.style.cursor = 'grab';
            const uid = this.drag.uid;
            this.drag = null;
            if (moved < 5) this.cb.onSelect?.(uid);
            return;
        }
        if (moved < 5) this.cb.onSelect?.(this.pick(e)?.uid ?? null);
    }

    emitHover(uid) {
        if (uid == null) return this.cb.onHover?.(null);
        const g = this.deviceGroup.children.find((c) => c.userData.uid === uid);
        if (!g) return this.cb.onHover?.(null);
        const v = new THREE.Vector3(0, g.userData.h + 0.02, this.L.railZ);
        g.localToWorld(v);
        v.project(this.camera);
        const rect = this.renderer.domElement.getBoundingClientRect();
        this.cb.onHover?.({ uid, x: ((v.x + 1) / 2) * rect.width, y: ((1 - v.y) / 2) * rect.height });
    }

    // ------------------------------------------------------------------ Loop

    resize() {
        const w = this.container.clientWidth || 1;
        const h = this.container.clientHeight || 1;
        this.renderer.setSize(w, h, false);
        this.renderer.domElement.style.width = '100%';
        this.renderer.domElement.style.height = '100%';
        this.camera.aspect = w / h;
        this.camera.updateProjectionMatrix();
    }

    tick() {
        const dt = Math.min(this.clock.getDelta(), 0.05);
        const t = this.clock.elapsedTime;

        if (this.tween) {
            this.tween.t = Math.min(1, this.tween.t + dt / 0.9);
            const k = this.tween.t < 0.5 ? 4 * this.tween.t ** 3 : 1 - (-2 * this.tween.t + 2) ** 3 / 2;
            this.camera.position.lerpVectors(this.tween.fromPos, this.tween.toPos, k);
            this.controls.target.lerpVectors(this.tween.fromTarget, this.tween.toTarget, k);
            if (this.tween.t >= 1) this.tween = null;
        }

        if (this.door) {
            this.doorAngle += (this.doorTarget - this.doorAngle) * (reducedMotion ? 1 : Math.min(1, dt * 6));
            this.door.rotation.y = this.doorAngle;
        }

        if (!reducedMotion) {
            for (const l of this.leds) l.mesh.visible = l.steady || Math.sin(t * l.speed + l.phase) > -0.2;
        }

        this.controls.update();
        this.renderer.render(this.scene, this.camera);
    }
}
