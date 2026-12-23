import './styles.css';
import { definePterodactylExtension } from '@pterodactyl/sdk';

export default definePterodactylExtension({
    setup({ screens }) {
        const load = () => import('./LeaderboardScreen');
        screens.register('leaderboard', async () => {
            const { default: Board } = await load();
            return { default: () => <Board /> };
        });
        Object.assign(window, { alfaLeaderboardScreen: load });
    },
});
