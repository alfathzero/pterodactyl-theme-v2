import { useEffect, useRef } from 'react';
import type { ViewProps } from '@pterodactyl/sdk/theme';

type Point = [number, number, number];

function makePoints(count: number): Point[] {
    const points: Point[] = [];
    const golden = Math.PI * (3 - Math.sqrt(5));
    for (let i = 0; i < count; i += 1) {
        const y = 1 - (i / (count - 1)) * 2;
        const radius = Math.sqrt(Math.max(0, 1 - y * y));
        const theta = golden * i;
        points.push([Math.cos(theta) * radius, y, Math.sin(theta) * radius]);
    }
    return points;
}

function GlobeCanvas() {
    const ref = useRef<HTMLCanvasElement | null>(null);

    useEffect(() => {
        const canvas = ref.current;
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        const points = makePoints(260);
        let frame = 0;
        let width = 0;
        let height = 0;
        let dpr = 1;
        let rotation = 0;

        const resize = () => {
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            width = window.innerWidth;
            height = window.innerHeight;
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            canvas.style.width = `${width}px`;
            canvas.style.height = `${height}px`;
        };

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const draw = () => {
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.clearRect(0, 0, width, height);
            const cx = width / 2;
            const cy = height / 2;
            const radius = Math.min(width, height) * 0.33;
            const tilt = -0.32;
            const cosTilt = Math.cos(tilt);
            const sinTilt = Math.sin(tilt);

            for (const [px, py, pz] of points) {
                const cos = Math.cos(rotation);
                const sin = Math.sin(rotation);
                const x = px * cos - pz * sin;
                const z = px * sin + pz * cos;
                const y2 = py * cosTilt - z * sinTilt;
                const z2 = py * sinTilt + z * cosTilt;
                const perspective = 1 / (2.6 - z2);
                const sx = cx + x * radius * perspective * 2.2;
                const sy = cy + y2 * radius * perspective * 2.2;
                const depth = (z2 + 1) / 2;
                const alpha = 0.18 + depth * 0.62;
                const size = 0.9 + depth * 1.8;
                ctx.beginPath();
                ctx.arc(sx, sy, size, 0, Math.PI * 2);
                ctx.fillStyle = depth > 0.62 ? `rgba(196,181,253,${alpha})` : `rgba(103,232,249,${alpha})`;
                ctx.fill();
            }

            ctx.strokeStyle = 'rgba(139,92,246,0.22)';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.ellipse(cx, cy, radius * 1.08, radius * 1.08, -0.32, 0, Math.PI * 2);
            ctx.stroke();
            ctx.strokeStyle = 'rgba(34,211,238,0.18)';
            ctx.beginPath();
            ctx.ellipse(cx, cy, radius * 1.25, radius * 1.25, 0.42, 0, Math.PI * 2);
            ctx.stroke();

            if (!reduced) rotation += 0.0028;
            frame = requestAnimationFrame(draw);
        };

        resize();
        window.addEventListener('resize', resize);
        draw();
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
            <GlobeCanvas />
            <div className='alfa-auth-card-layer'>
                <Default />
            </div>
        </div>
    );
}
