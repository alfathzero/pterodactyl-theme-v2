import './styles.css';
import { definePterodactylExtension } from '@pterodactyl/sdk';

export default definePterodactylExtension({
    setup({ screens, views }) {
        screens.register('widgets', () => import('./AdminWidgetsScreen'));
        views.override('page.dashboard', { load: () => import('./Dashboard') });
    },
});
