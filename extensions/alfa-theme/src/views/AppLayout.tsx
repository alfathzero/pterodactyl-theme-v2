import type { ViewProps } from '@pterodactyl/sdk/theme';
import Orb from '../components/Orb';
import AnnouncementIsland from '../components/AnnouncementIsland';
import PushOptIn from '../components/PushOptIn';
import ThemeBackground from '../components/ThemeBackground';
import GreetingToast from '../components/GreetingToast';

export default function AppLayout({ model, Default }: ViewProps<'layout.app'>) {
    return (
        <div className='alfa-shell'>
            <div className='alfa-aurora' aria-hidden>
                <span className='alfa-blob alfa-blob-1' />
                <span className='alfa-blob alfa-blob-2' />
                <span className='alfa-blob alfa-blob-3' />
            </div>
            <Default />
            <ThemeBackground />
            <AnnouncementIsland />
            <PushOptIn />
            <GreetingToast username={model.user?.username} />
            <Orb floating />
        </div>
    );
}
