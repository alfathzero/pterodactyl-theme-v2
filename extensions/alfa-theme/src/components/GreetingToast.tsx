import { useEffect, useState } from 'react';

function greetingNow(): { waktu: string; emoji: string } {
    const hour = new Date().getHours();
    if (hour >= 4 && hour < 11) return { waktu: 'Pagi', emoji: '🌆' };
    if (hour >= 11 && hour < 15) return { waktu: 'Siang', emoji: '🏙️' };
    if (hour >= 15 && hour < 18) return { waktu: 'Sore', emoji: '🌇' };
    return { waktu: 'Malam', emoji: '🌃' };
}

export default function GreetingToast({ username }: { username?: string | null }) {
    const [greeting] = useState(greetingNow);
    const [shown, setShown] = useState(false);
    const [leaving, setLeaving] = useState(false);
    const [gone, setGone] = useState(false);

    useEffect(() => {
        const enter = window.setTimeout(() => setShown(true), 100);
        const leave = window.setTimeout(() => setLeaving(true), 4000);
        const remove = window.setTimeout(() => setGone(true), 5000);
        return () => {
            window.clearTimeout(enter);
            window.clearTimeout(leave);
            window.clearTimeout(remove);
        };
    }, []);

    if (gone) return null;

    const name = username || 'Sayang';

    return (
        <div
            className={`alfa-greet${shown ? ' is-shown' : ''}${leaving ? ' is-leaving' : ''}`}
            role='status'
            aria-live='polite'
        >
            <span className='alfa-greet-spinner' aria-hidden />
            <div className='alfa-greet-card'>
                <div className='alfa-greet-layout'>
                    <div className='alfa-greet-text'>
                        <div className='alfa-greet-hi'>Hai {name} 👋,</div>
                        <div className='alfa-greet-main'>Selamat {greeting.waktu} 😊</div>
                    </div>
                    <div className='alfa-greet-icon' aria-hidden>{greeting.emoji}</div>
                </div>
            </div>
        </div>
    );
}
