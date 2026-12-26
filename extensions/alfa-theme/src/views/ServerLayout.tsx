import { ExternalLink } from 'lucide-react';
import { Icon, NavigationLabel, SubNavigation, SubNavigationLayout } from '@pterodactyl/sdk';
import { Main, Slot, type NavItem, type ViewProps } from '@pterodactyl/sdk/theme';
import Orb from '../components/Orb';
import MusicOrb from '../components/MusicOrb';
import AnnouncementIsland from '../components/AnnouncementIsland';

/**
 * Extension yang selalu ditempel di baris navigasi (tidak masuk menu "More" di HP).
 */
const PINNED_EXTENSIONS: readonly string[] = ['alfa-ai-agent'];

/** An icon in the row; it is named once the navigation collapses or moves it into the menu. */
function AdminLinkLabel({ placement }: { placement: 'row' | 'menu' }) {
    return (
        <span className='inline-flex items-center gap-2 align-top' title='Open server administration'>
            <Icon icon={ExternalLink} aria-hidden />
            <span className={placement === 'row' ? 'sr-only in-data-collapsed:not-sr-only' : undefined}>
                Open Admin Area
            </span>
        </span>
    );
}

export default function ServerLayout({ model, className, children }: ViewProps<'layout.server'>) {
    const { adminLink } = model;
    const items: readonly NavItem[] = adminLink ? [...model.nav.items, adminLink] : model.nav.items;

    const canOverflow = (item: NavItem): boolean => {
        // Hanya AI Agent yang dipin di baris; item lain boleh pindah ke menu "More" di HP.
        if (item.extensionId !== undefined && PINNED_EXTENSIONS.includes(item.extensionId)) {
            return false;
        }
        return true;
    };

    return (
        <div className='alfa-shell'>
            <SubNavigationLayout
                className={className}
                navigation={
                    <SubNavigation
                        items={items}
                        canOverflow={canOverflow}
                        renderItem={(item, state) =>
                            item === adminLink ? (
                                <AdminLinkLabel placement={state.placement} />
                            ) : (
                                <NavigationLabel
                                    label={item.label}
                                    group={item.group}
                                    icon={item.extensionId === undefined ? null : item.icon}
                                    badge={state.badge}
                                />
                            )
                        }
                        before={<Slot name='server.navigation.before' data={model.server} />}
                        after={<Slot name='server.navigation.after' data={model.server} />}
                    />
                }
            >
                <Main>{children}</Main>
            </SubNavigationLayout>
            <AnnouncementIsland />
            <MusicOrb />
            <Orb floating />
        </div>
    );
}
