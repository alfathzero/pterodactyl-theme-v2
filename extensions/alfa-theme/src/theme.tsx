import { defineTheme, lazyView } from '@pterodactyl/sdk/theme';
import { alfaSkins } from './skins';

export default defineTheme({
    ui: alfaSkins,
    views: {
        'layout.app': lazyView(() => import('./views/AppLayout')),
        'layout.admin': lazyView(() => import('./views/AdminLayout')),
        'layout.server': lazyView(() => import('./views/ServerLayout')),
        'layout.account': lazyView(() => import('./views/AccountLayout')),
        'page.auth.login': lazyView(() => import('./views/LoginPage')),
        'dashboard.serverList': lazyView(() => import('./views/ServerList')),
        'server.stats': lazyView(() => import('./views/ConsoleStats')),
    },
});
