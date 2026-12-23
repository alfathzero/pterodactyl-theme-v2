import type { ViewProps } from '@pterodactyl/sdk/theme';
import { usePanelLocation } from '@pterodactyl/sdk';
import Orb from '../components/Orb';
import AnnouncementIsland from '../components/AnnouncementIsland';

export default function AppLayout({ Default }: ViewProps<'layout.app'>) {
    const { pathname } = usePanelLocation();
    return (
        <div className='alfa-shell'>
            <div className='alfa-aurora' aria-hidden>
                <span className='alfa-blob alfa-blob-1' />
                <span className='alfa-blob alfa-blob-2' />
                <span className='alfa-blob alfa-blob-3' />
            </div>
            <Default />
            <AnnouncementIsland />
            {pathname === '/' && <Orb floating />}
        </div>
    );
}
