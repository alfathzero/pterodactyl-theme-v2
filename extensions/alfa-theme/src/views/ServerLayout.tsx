import type { ViewProps } from '@pterodactyl/sdk/theme';
import Orb from '../components/Orb';
import MusicOrb from '../components/MusicOrb';
import AnnouncementIsland from '../components/AnnouncementIsland';

export default function ServerLayout({ Default }: ViewProps<'layout.server'>) {
    return (
        <div className='alfa-shell'>
            <Default />
            <AnnouncementIsland />
            <MusicOrb />
            <Orb floating />
        </div>
    );
}
