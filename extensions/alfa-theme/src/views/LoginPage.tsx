import { useEffect, useRef } from 'react';
import type { ViewProps } from '@pterodactyl/sdk/theme';

interface Star {
    x: number; // posisi piringan (layar x)
    y: number; // posisi piringan (layar y)
    z: number; // tebal/depth piringan
    r: number; // radius dasar
    a: number; // alpha dasar
    bright: boolean;
    tw: number;
    ph: number;
}

interface Flake {
    x: number;
    y: number;
    s: number;
    a: number;
    rot: number;
    phase: number;
}

interface Dust {
    x: number;
    y: number;
    a: number;
    tw: number;
    ph: number;
}

function gauss(): number {
    // Box–Muller, rata-rata 0, sd 1
    let u = 0;
    let v = 0;
    while (u === 0) u = Math.random();
    while (v === 0) v = Math.random();
    return Math.sqrt(-2 * Math.log(u)) * Math.cos(2 * Math.PI * v);
}

const ARMS = 2;
const ARM_WRAP = 4.6; // puntiran lengan spiral
const TILT = 0.34; // kemiringan piringan (rad) — kecil biar tetap bulat

function buildStars(discR: number): Star[] {
    const stars: Star[] = [];
    const total = 2300;
    for (let i = 0; i < total; i += 1) {
        let x: number;
        let y: number;
        let z: number;
        let isBulge = false;
        if (i < total * 0.3) {
            // Bulge inti: gumpalan gaussian 3D di pusat
            isBulge = true;
            const r = Math.abs(gauss()) * discR * 0.27;
            const th = Math.random() * Math.PI * 2;
            const ph = Math.acos(2 * Math.random() - 1);
            x = r * Math.sin(ph) * Math.cos(th);
            y = r * Math.sin(ph) * Math.sin(th);
            z = r * Math.cos(ph) * 0.62;
        } else if (i < total * 0.82) {
            // Lengan spiral: melingkar keluar dari inti
            const rr = Math.pow(Math.random(), 0.72) * discR;
            const base = Math.floor(Math.random() * ARMS) * Math.PI;
            const theta = base + ARM_WRAP * (rr / discR) + gauss() * 0.2;
            const rad = Math.max(0, rr + gauss() * discR * 0.04);
            x = rad * Math.cos(theta);
            y = rad * Math.sin(theta);
            z = gauss() * discR * 0.045;
        } else {
            // Bintang piringan tersebar
            const rr = Math.sqrt(Math.random()) * discR * 1.02;
            const th = Math.random() * Math.PI * 2;
            x = rr * Math.cos(th);
            y = rr * Math.sin(th);
            z = gauss() * discR * 0.05;
        }
        const dist = Math.sqrt(x * x + y * y) / discR;
        const coreBoost = Math.max(0, 1 - dist * 2.2);
        stars.push({
            x,
            y,
            z,
            r: isBulge ? 0.7 + Math.random() * 1.9 : 0.6 + Math.random() * 1.7,
            a: (isBulge ? 0.62 : 0.42) + coreBoost * 0.35 + Math.random() * 0.25,
            bright: isBulge ? Math.random() < 0.35 : Math.random() < 0.18,
            tw: 0.5 + Math.random() * 1.8,
            ph: Math.random() * Math.PI * 2,
        });
    }
    return stars;
}

function buildFlakes(width: number, height: number): Flake[] {
    const flakes: Flake[] = [];
    for (let i = 0; i < 42; i += 1) {
        flakes.push({
            x: Math.random() * width,
            y: Math.random() * height,
            s: 6 + Math.random() * 14,
            a: 0.1 + Math.random() * 0.2,
            rot: Math.random() * Math.PI,
            phase: Math.random() * Math.PI * 2,
        });
    }
    return flakes;
}

function buildDust(width: number, height: number): Dust[] {
    const dust: Dust[] = [];
    for (let i = 0; i < 230; i += 1) {
        dust.push({
            x: Math.random() * width,
            y: Math.random() * height,
            a: 0.14 + Math.random() * 0.28,
            tw: 0.4 + Math.random() * 1.6,
            ph: Math.random() * Math.PI * 2,
        });
    }
    return dust;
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
        let flakes: Flake[] = [];
        let dust: Dust[] = [];
        let glow: CanvasGradient | null = null;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const buildAll = () => {
            const span = Math.min(width, height);
            const discR = span * 0.36;
            stars = buildStars(discR);
            flakes = buildFlakes(width, height);
            dust = buildDust(width, height);
            const cx = width / 2;
            const cy = height * 0.37;
            const glowR = discR * 1.15;
            glow = ctx.createRadialGradient(cx, cy, glowR * 0.06, cx, cy, glowR);
            glow.addColorStop(0, 'rgba(99,102,241,0.34)');
            glow.addColorStop(0.5, 'rgba(99,102,241,0.16)');
            glow.addColorStop(1, 'rgba(99,102,241,0)');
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

        const drawStar = (
            sx: number,
            sy: number,
            radius: number,
            alpha: number,
            bright: boolean,
            t: number,
            tw: number,
            ph: number
        ) => {
            const twinkle = 0.55 + 0.45 * Math.sin(t * 0.001 * tw + ph);
            ctx.globalAlpha = Math.max(0, Math.min(1, alpha * twinkle));
            ctx.fillStyle = bright ? 'rgba(224,242,254,1)' : 'rgba(147,197,253,1)';
            ctx.beginPath();
            ctx.arc(sx, sy, Math.max(0.4, radius), 0, Math.PI * 2);
            ctx.fill();
            if (radius > 1.6) {
                ctx.globalAlpha = ctx.globalAlpha * 0.16;
                ctx.fillStyle = 'rgba(103,232,249,1)';
                ctx.beginPath();
                ctx.arc(sx, sy, radius * 2.6, 0, Math.PI * 2);
                ctx.fill();
            }
        };

        const drawFlake = (fl: Flake, t: number) => {
            const sway = Math.sin(t * 0.0016 + fl.phase) * 3;
            const y = reduced ? fl.y : (fl.y + (t * 0.008) % (height + 80));
            ctx.save();
            ctx.translate(fl.x + sway, y);
            ctx.rotate(fl.rot + (reduced ? 0 : t * 0.0003 + sway * 0.012));
            ctx.strokeStyle = 'rgba(186,230,253,1)';
            ctx.lineWidth = 1;
            ctx.globalAlpha = fl.a;
            ctx.beginPath();
            for (let k = 0; k < 6; k += 1) {
                const a = (k * Math.PI) / 3;
                const dx = (Math.cos(a) * fl.s) / 2;
                const dy = (Math.sin(a) * fl.s) / 2;
                ctx.moveTo(-dx, -dy);
                ctx.lineTo(dx, dy);
            }
            ctx.stroke();
            ctx.restore();
        };

        const draw = (t: number) => {
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.clearRect(0, 0, width, height);
            ctx.globalAlpha = 1;

            const span = Math.min(width, height);
            const cx = width / 2;
            const cy = height * 0.37;
            const discR = span * 0.36;
            const cosR = Math.cos(rotation);
            const sinR = Math.sin(rotation);
            const cosT = Math.cos(TILT);
            const sinT = Math.sin(TILT);
            const elapsed = reduced ? 0 : t;

            if (glow) {
                ctx.globalAlpha = 1;
                ctx.fillStyle = glow;
                ctx.fillRect(0, 0, width, height);
            }

            for (const d of dust) {
                ctx.globalAlpha = d.a * (0.55 + 0.45 * Math.sin(t * 0.0013 * d.tw + d.ph));
                ctx.fillStyle = 'rgba(186,230,253,1)';
                ctx.beginPath();
                ctx.arc(d.x, d.y, 0.8, 0, Math.PI * 2);
                ctx.fill();
            }

            for (const s of stars) {
                // putar piringan di bidangnya, lalu miringkan tipis buat kesan 3D
                const xr = s.x * cosR - s.y * sinR;
                const yr = s.x * sinR + s.y * cosR;
                const yT = yr * cosT - s.z * sinT;
                const zT = yr * sinT + s.z * cosT;
                const persp = 2.6 / (2.6 - (zT / span) * 0.85);
                const sx = cx + xr * persp;
                const sy = cy + yT * persp;
                if (sx < -40 || sx > width + 40 || sy < -40 || sy > height + 40) continue;
                const depth = Math.max(0, Math.min(1, (zT / discR + 1) / 2));
                const alpha = s.a * (0.7 + depth * 0.55);
                const radius = Math.min(s.r * persp * (width / 950), 4.8);
                drawStar(sx, sy, radius, alpha, s.bright, elapsed, s.tw, s.ph);
            }

            for (const f of flakes) {
                drawFlake(f, elapsed);
            }

            if (!reduced) rotation += 0.0007;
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
        </div>
    );
}
