import { useEffect, useRef } from 'react';
import type { ViewProps } from '@pterodactyl/sdk/theme';
import LoginMusic from '../components/LoginMusic';

interface Star {
    x: number;
    y: number;
    z: number;
    r: number;
    a: number;
    color: string;
    tw: number;
    ph: number;
    flare: boolean;
}

interface NebulaPuff {
    x: number;
    y: number;
    z: number;
    r: number;
    a: number;
    color: string;
}

interface BgStar {
    x: number;
    y: number;
    r: number;
    a: number;
    tw: number;
    ph: number;
    color: string;
}

function gauss(): number {
    let u = 0;
    let v = 0;
    while (u === 0) u = Math.random();
    while (v === 0) v = Math.random();
    return Math.sqrt(-2 * Math.log(u)) * Math.cos(2 * Math.PI * v);
}

const ARMS = 2;
const ARM_WRAP = 4.4;
const TILT = 0.92; // ~53 deg — agak miring, tapi lengan spiral gak dempul jadi satu
const ROLL = -0.42; // ~-24 deg diagonal kiri-bawah ke kanan-atas

const CORE_COLORS = ['255,247,237', '254,243,199', '253,230,138', '255,255,255'];
const ARM_COLORS = ['147,197,253', '103,232,249', '165,180,252', '196,181,253', '224,242,254'];

function pick<T>(arr: T[]): T {
    return arr[Math.floor(Math.random() * arr.length)];
}

function buildGalaxy(discR: number): { stars: Star[]; puffs: NebulaPuff[] } {
    const stars: Star[] = [];
    const puffs: NebulaPuff[] = [];
    // Kerapatan bintang ikut luas galaksi (supaya desktop gede gak jadi jarang/burem)
    const totalStars = Math.min(14000, Math.round(3200 * 1.4 * (discR / 446) ** 2));

    for (let i = 0; i < totalStars; i += 1) {
        let x: number;
        let y: number;
        let z: number;
        let isCore = false;

        if (i < totalStars * 0.24) {
            // Inti padat (bulge) hangat
            isCore = true;
            const r = Math.abs(gauss()) * discR * 0.16;
            const th = Math.random() * Math.PI * 2;
            const ph = Math.acos(2 * Math.random() - 1);
            x = r * Math.sin(ph) * Math.cos(th);
            y = r * Math.sin(ph) * Math.sin(th);
            z = r * Math.cos(ph) * 0.45;
        } else if (i < totalStars * 0.93) {
            // Lengan spiral logaritmik rapat
            const rr = (0.08 + Math.pow(Math.random(), 0.78) * 0.92) * discR;
            const arm = Math.floor(Math.random() * ARMS);
            const sub = Math.random() < 0.25 ? 0.45 : 0;
            const base = arm * Math.PI + sub;
            const spread = 0.14 + (rr / discR) * 0.18;
            const theta = base + ARM_WRAP * Math.log(1 + (rr / discR) * 3.2) + gauss() * spread;
            const rad = Math.max(0, rr + gauss() * discR * 0.035);
            x = rad * Math.cos(theta);
            y = rad * Math.sin(theta);
            z = gauss() * discR * 0.022;
        } else {
            // Halo piringan luar
            const rr = Math.pow(Math.random(), 0.65) * discR * 1.08;
            const th = Math.random() * Math.PI * 2;
            x = rr * Math.cos(th);
            y = rr * Math.sin(th);
            z = gauss() * discR * 0.035;
        }

        const dist = Math.sqrt(x * x + y * y) / discR;
        const coreMix = Math.max(0, 1 - dist * 2.6);
        const color = isCore || coreMix > 0.45 ? pick(CORE_COLORS) : pick(ARM_COLORS);

        stars.push({
            x,
            y,
            z,
            r: isCore ? 0.5 + Math.random() * 1.0 : 0.42 + Math.random() * 1.05,
            a: (isCore ? 0.72 : 0.52) + coreMix * 0.28 + Math.random() * 0.2,
            color,
            tw: 0.6 + Math.random() * 1.6,
            ph: Math.random() * Math.PI * 2,
            flare: !isCore && Math.random() < 0.025,
        });
    }

    // Awan nebula tipis di sepanjang lengan & inti (dikecilin biar gak burem)
    for (let i = 0; i < 70; i += 1) {
        const isCore = i < 14;
        let x: number;
        let y: number;
        let z: number;
        if (isCore) {
            const r = Math.abs(gauss()) * discR * 0.12;
            const th = Math.random() * Math.PI * 2;
            x = r * Math.cos(th);
            y = r * Math.sin(th);
            z = gauss() * discR * 0.015;
        } else {
            const rr = (0.18 + Math.random() * 0.7) * discR;
            const arm = Math.floor(Math.random() * ARMS);
            const theta = arm * Math.PI + ARM_WRAP * Math.log(1 + (rr / discR) * 3.2) + gauss() * 0.14;
            x = rr * Math.cos(theta);
            y = rr * Math.sin(theta);
            z = gauss() * discR * 0.01;
        }
        puffs.push({
            x,
            y,
            z,
            r: isCore ? discR * 0.05 : discR * (0.028 + Math.random() * 0.032),
            a: isCore ? 0.022 : 0.014 + Math.random() * 0.016,
            color: isCore ? '253,230,138' : Math.random() < 0.5 ? '96,165,250' : '139,92,246',
        });
    }

    return { stars, puffs };
}

function buildBgStars(width: number, height: number): BgStar[] {
    const list: BgStar[] = [];
    const count = Math.min(160, Math.max(80, Math.floor((width * height) / 7200)));
    for (let i = 0; i < count; i += 1) {
        list.push({
            x: Math.random() * width,
            y: Math.random() * height,
            r: 0.35 + Math.random() * 0.6,
            a: 0.12 + Math.random() * 0.2,
            tw: 0.5 + Math.random() * 1.5,
            ph: Math.random() * Math.PI * 2,
            color: Math.random() < 0.25 ? '254,243,199' : '224,242,254',
        });
    }
    return list;
}

function GalaxyCanvas() {
    const ref = useRef<HTMLCanvasElement | null>(null);

    useEffect(() => {
        const canvas = ref.current;
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        let width = 0;
        let height = 0;
        let dpr = 1;
        let rotation = 0;
        let frame = 0;
        let stars: Star[] = [];
        let puffs: NebulaPuff[] = [];
        let bgStars: BgStar[] = [];
        let discR = 300;
        let cx = 0;
        let cy = 0;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const buildAll = () => {
            const isPortrait = height > width * 1.15;
            // Lanskap: galaksi divisualkan lebar biar menyapu di belakang form
            discR = isPortrait ? width * 0.62 : Math.min(width * 0.44, height * 0.68);
            cx = width * 0.5;
            cy = isPortrait ? height * 0.68 : height * 0.58;
            const built = buildGalaxy(discR);
            stars = built.stars;
            puffs = built.puffs;
            bgStars = buildBgStars(width, height);
        };

        const resize = () => {
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            width = window.innerWidth;
            height = window.innerHeight;
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            canvas.style.width = `${width}px`;
            canvas.style.height = `${height}px`;
            buildAll();
        };

        const project = (px: number, py: number, pz: number, cosR: number, sinR: number) => {
            const cosT = Math.cos(TILT);
            const sinT = Math.sin(TILT);
            const cosRoll = Math.cos(ROLL);
            const sinRoll = Math.sin(ROLL);

            // Putar di bidang galaksi
            const xr = px * cosR - py * sinR;
            const yr = px * sinR + py * cosR;

            // Miringkan piringan (tilt)
            const yT = yr * cosT - pz * sinT;
            const zT = yr * sinT + pz * cosT;

            // Miringkan diagonal di layar (roll)
            const xD = xr * cosRoll - yT * sinRoll;
            const yD = xr * sinRoll + yT * cosRoll;

            const persp = 2.8 / (2.8 - (zT / Math.max(discR, 1)) * 0.65);
            return {
                sx: cx + xD * persp,
                sy: cy + yD * persp,
                zT,
                persp,
            };
        };

        const draw = (t: number) => {
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.clearRect(0, 0, width, height);

            const elapsed = reduced ? 0 : t;
            const cosR = Math.cos(rotation);
            const sinR = Math.sin(rotation);

            // 1. Bintang latar tajam
            for (const b of bgStars) {
                const tw = 0.65 + 0.35 * Math.sin(elapsed * 0.0012 * b.tw + b.ph);
                ctx.globalAlpha = b.a * tw;
                ctx.fillStyle = `rgb(${b.color})`;
                ctx.beginPath();
                ctx.arc(b.x, b.y, b.r, 0, Math.PI * 2);
                ctx.fill();
            }

            // 2. Glow elips miring di inti galaksi (halus & kecil biar gak gumpalan burem)
            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(ROLL);
            ctx.scale(1, Math.cos(TILT) * 1.15);
            const coreGlow = ctx.createRadialGradient(0, 0, 0, 0, 0, discR * 0.3);
            coreGlow.addColorStop(0, 'rgba(255,247,237,0.2)');
            coreGlow.addColorStop(0.3, 'rgba(253,230,138,0.1)');
            coreGlow.addColorStop(0.6, 'rgba(96,165,250,0.05)');
            coreGlow.addColorStop(1, 'rgba(96,165,250,0)');
            ctx.globalAlpha = 1;
            ctx.fillStyle = coreGlow;
            ctx.beginPath();
            ctx.arc(0, 0, discR * 0.3, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();

            // 3. Awan nebula lengan spiral
            for (const p of puffs) {
                const pt = project(p.x, p.y, p.z, cosR, sinR);
                if (pt.sx < -60 || pt.sx > width + 60 || pt.sy < -60 || pt.sy > height + 60) continue;
                const rad = p.r * pt.persp;
                const g = ctx.createRadialGradient(pt.sx, pt.sy, 0, pt.sx, pt.sy, rad);
                g.addColorStop(0, `rgba(${p.color},${p.a})`);
                g.addColorStop(1, `rgba(${p.color},0)`);
                ctx.globalAlpha = 1;
                ctx.fillStyle = g;
                ctx.beginPath();
                ctx.arc(pt.sx, pt.sy, rad, 0, Math.PI * 2);
                ctx.fill();
            }

            // 4. Bintang galaksi tajam (tanpa blur berlebih)
            for (const s of stars) {
                const pt = project(s.x, s.y, s.z, cosR, sinR);
                if (pt.sx < -20 || pt.sx > width + 20 || pt.sy < -20 || pt.sy > height + 20) continue;
                const tw = 0.78 + 0.22 * Math.sin(elapsed * 0.0011 * s.tw + s.ph);
                const depth = Math.max(0, Math.min(1, (pt.zT / Math.max(discR, 1) + 1) / 2));
                const alpha = Math.min(1, s.a * (0.72 + depth * 0.42) * tw);
                const radius = Math.min(s.r * pt.persp, 1.55);

                ctx.globalAlpha = alpha;
                ctx.fillStyle = `rgb(${s.color})`;
                ctx.beginPath();
                ctx.arc(pt.sx, pt.sy, radius, 0, Math.PI * 2);
                ctx.fill();

                if (s.flare) {
                    ctx.globalAlpha = alpha * 0.4;
                    ctx.strokeStyle = `rgb(${s.color})`;
                    ctx.lineWidth = 0.6;
                    const len = radius * 2.6;
                    ctx.beginPath();
                    ctx.moveTo(pt.sx - len, pt.sy);
                    ctx.lineTo(pt.sx + len, pt.sy);
                    ctx.moveTo(pt.sx, pt.sy - len);
                    ctx.lineTo(pt.sx, pt.sy + len);
                    ctx.stroke();
                }
            }

            ctx.globalAlpha = 1;
            if (!reduced) rotation += 0.00045;
            frame = requestAnimationFrame((now) => draw(now));
        };

        resize();
        window.addEventListener('resize', resize);
        frame = requestAnimationFrame((now) => draw(now));
        return () => {
            cancelAnimationFrame(frame);
            window.removeEventListener('resize', resize);
        };
    }, []);

    return <canvas ref={ref} className='alfa-auth-globe' aria-hidden />;
}

export default function LoginPage({ Default }: ViewProps<'page.auth.login'>) {
    return (
        <div className='alfa-auth-wrap'>
            <GalaxyCanvas />
            <div className='alfa-auth-card-layer'>
                <Default />
            </div>
            <LoginMusic />
        </div>
    );
}
