import { useEffect, useRef } from 'react';
import type { ViewProps } from '@pterodactyl/sdk/theme';

interface Star {
    x: number;
    y: number;
    z: number;
    r: number; // base radius (px, sebelum proyeksi)
    baseA: number; // alpha dasar
    bright: boolean; // titik terang ~cyan/putih
    tw: number; // kecepatan twinkle
    ph: number; // fase twinkle
}

interface Flake {
    x: number;
    y: number;
    s: number; // ukuran keping
    a: number; // alpha
    rot: number; // rotasi awal
    phase: number; // fase ayunan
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

function buildStars(span: number): Star[] {
    const stars: Star[] = [];
    const coreR = span * 0.36;
    const armR = span * 0.88;
    for (let i = 0; i < 1900; i += 1) {
        let x: number;
        let y: number;
        let z: number;
        if (i < 1900 * 0.72) {
            // Inti padat: gugus gaussian 3D
            const r = Math.abs(gauss()) * coreR;
            const th = Math.random() * Math.PI * 2;
            const ph = Math.acos(2 * Math.random() - 1);
            x = r * Math.sin(ph) * Math.cos(th);
            y = r * Math.sin(ph) * Math.sin(th) * 0.82;
            z = r * Math.cos(ph);
        } else {
            // Lengan spiral (wisps) memancar dari inti
            const arm = Math.floor(Math.random() * 3);
            const rr = (0.2 + Math.abs(gauss()) * 0.8) * armR;
            const ang = arm * ((Math.PI * 2) / 3) + rr * 0.009 + (Math.random() - 0.5) * 0.55;
            x = rr * Math.cos(ang);
            y = (Math.random() - 0.5) * span * 0.13;
            z = rr * Math.sin(ang) * 0.72 + (Math.random() - 0.5) * span * 0.18;
        }
        const depthF = (z + coreR) / (coreR * 2);
        stars.push({
            x,
            y,
            z,
            r: 0.5 + Math.random() * (0.6 + Math.abs(gauss()) * 2),
            baseA: 0.28 + Math.max(0, Math.min(1, depthF)) * 0.85,
            bright: Math.random() < 0.17,
            tw: 0.5 + Math.random() * 1.8,
            ph: Math.random() * Math.PI * 2,
        });
    }
    return stars;
}

function buildFlakes(width: number, height: number): Flake[] {
    const flakes: Flake[] = [];
    for (let i = 0; i < 30; i += 1) {
        flakes.push({
            x: Math.random() * width,
            y: Math.random() * height,
            s: 5 + Math.random() * 11,
            a: 0.05 + Math.random() * 0.13,
            rot: Math.random() * Math.PI,
            phase: Math.random() * Math.PI * 2,
        });
    }
    return flakes;
}

function buildDust(width: number, height: number): Dust[] {
    const dust: Dust[] = [];
    for (let i = 0; i < 90; i += 1) {
        dust.push({
            x: Math.random() * width,
            y: Math.random() * height,
            a: 0.06 + Math.random() * 0.16,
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
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const buildAll = () => {
            const span = Math.min(width, height);
            stars = buildStars(span);
            flakes = buildFlakes(width, height);
            dust = buildDust(width, height);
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

        const drawStar = (sx: number, sy: number, radius: number, alpha: number, bright: boolean, t: number, tw: number, ph: number) => {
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

            const cx = width / 2;
            const cy = height * 0.34;
            const span = Math.min(width, height);
            const cos = Math.cos(rotation);
            const sin = Math.sin(rotation);
            const elapsed = reduced ? 0 : t;

            for (const d of dust) {
                ctx.globalAlpha = d.a * (0.5 + 0.5 * Math.sin(t * 0.0013 * d.tw + d.ph));
                ctx.fillStyle = 'rgba(186,230,253,1)';
                ctx.beginPath();
                ctx.arc(d.x, d.y, 0.7, 0, Math.PI * 2);
                ctx.fill();
            }

            for (const s of stars) {
                const x1 = s.x * cos - s.z * sin;
                const z1 = s.x * sin + s.z * cos;
                const p = 1 / (2.4 - (z1 / span) * 1.5);
                const sx = cx + x1 * p;
                const sy = cy + s.y * p;
                if (sx < -40 || sx > width + 40 || sy < -40 || sy > height + 40) continue;
                const depth = z1 / span; // -0.88..0.88
                const alpha = s.baseA * (0.55 + ((depth + 0.6) / 1.2) * 0.5);
                const radius = Math.min(s.r * p * (width / 900), 3.6);
                drawStar(sx, sy, radius, alpha, s.bright, elapsed, s.tw, s.ph);
            }

            for (const f of flakes) {
                drawFlake(f, elapsed);
            }

            if (!reduced) rotation += 0.0009;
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
