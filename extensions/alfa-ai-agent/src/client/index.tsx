import './styles.css';
import { definePterodactylExtension } from '@pterodactyl/sdk';

export default definePterodactylExtension({
    setup({ screens }) {
        screens.register('ai', () => import('./AiAgentScreen'), {
            visible: ({ server }) => server?.attributes.server_owner === true,
        });
    },
});
