import './styles.css';
import { definePterodactylExtension } from '@pterodactyl/sdk';

export default definePterodactylExtension({
    setup({ screens }) {
        const load = () => import('./MusicScreen');
        screens.register('music', load);
        screens.register('login-music', () => import('./AdminLoginTrackScreen'));
        Object.assign(window, { alfaMusicScreen: load });
    },
});
