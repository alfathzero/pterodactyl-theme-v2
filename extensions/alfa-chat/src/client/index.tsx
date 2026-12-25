import './styles.css';
import { definePterodactylExtension } from '@pterodactyl/sdk';
import { setAlfaChatConfig } from './config';

export default definePterodactylExtension({
    setup({ screens, config }) {
        setAlfaChatConfig(config);
        const load = () => import('./ChatScreen');
        screens.register('chat', async () => {
            const { default: Chat } = await load();
            return { default: () => <Chat /> };
        });
        Object.assign(window, { alfaChatScreen: load });
    },
});
