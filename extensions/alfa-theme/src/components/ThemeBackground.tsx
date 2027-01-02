import { useEffect } from 'react';

const CLASS = 'alfa-has-bg';

/** Toggle class di <html> kalau admin memasang gambar latar belakang lewat setting tema. */
export default function ThemeBackground() {
    useEffect(() => {
        const rootEl = document.documentElement;
        const sync = () => {
            const value = getComputedStyle(rootEl).getPropertyValue('--alfa-theme-background-image').trim();
            rootEl.classList.toggle(CLASS, value !== '' && value !== 'none');
        };
        sync();
        const observer = new MutationObserver(sync);
        observer.observe(document.head, { childList: true, subtree: true, characterData: true });
        return () => {
            observer.disconnect();
            rootEl.classList.remove(CLASS);
        };
    }, []);
    return null;
}
