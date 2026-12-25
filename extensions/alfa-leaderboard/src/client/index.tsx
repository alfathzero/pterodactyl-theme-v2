import './styles.css';
import { definePterodactylExtension } from '@pterodactyl/sdk';
import { setAlfaLeaderboardConfig } from './config';

export default definePterodactylExtension({
    setup({ screens, config }) {
        setAlfaLeaderboardConfig(config);
        const load = () => import('./LeaderboardScreen');
        screens.register('leaderboard', async () => {
            const { default: Board } = await load();
            return { default: () => <Board /> };
        });
        Object.assign(window, { alfaLeaderboardScreen: load });
    },
});
