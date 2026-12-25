import './styles.css';
import { definePterodactylExtension } from '@pterodactyl/sdk';
import { setAlfaWidgetsConfig } from './config';

export default definePterodactylExtension({
    setup({ screens, views, config }) {
        setAlfaWidgetsConfig(config);
        screens.register('widgets', () => import('./AdminWidgetsScreen'));
        views.override('page.dashboard', { load: () => import('./Dashboard') });
    },
});
