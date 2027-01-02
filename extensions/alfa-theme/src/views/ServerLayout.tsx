import { ExternalLink } from 'lucide-react';
import { Icon, NavigationLabel, SubNavigation, SubNavigationLayout, type SubNavigationItemState } from '@pterodactyl/sdk';
import { Main, Slot, type NavItem, type ViewProps } from '@pterodactyl/sdk/theme';
import Orb from '../components/Orb';
import MusicOrb from '../components/MusicOrb';
import AnnouncementIsland from '../components/AnnouncementIsland';
import PushOptIn from '../components/PushOptIn';
import ThemeBackground from '../components/ThemeBackground';
import MobileSubNav from '../components/MobileSubNav';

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

    const renderRowItem = (item: NavItem, state: SubNavigationItemState) =>
        item === adminLink ? (
            <AdminLinkLabel placement={state.placement} />
        ) : (
            <NavigationLabel
                label={item.label}
                group={item.group}
                icon={item.extensionId === undefined ? null : item.icon}
                badge={state.badge}
            />
        );

    const renderMobileItem = (item: NavItem, state: SubNavigationItemState) =>
        item === adminLink ? (
            <AdminLinkLabel placement='menu' />
        ) : (
            <NavigationLabel label={item.label} group={item.group} icon={item.icon} badge={state.badge} />
        );

    return (
        <div className='alfa-shell'>
            <SubNavigationLayout
                className={className}
                navigation={
                    <>
                        <MobileSubNav items={items} renderItem={renderMobileItem} label='Navigasi server' />
                        <div className='alfa-subnav-desktop'>
                            <SubNavigation
                                items={items}
                                canOverflow={canOverflow}
                                renderItem={renderRowItem}
                                before={<Slot name='server.navigation.before' data={model.server} />}
                                after={<Slot name='server.navigation.after' data={model.server} />}
                            />
                        </div>
                    </>
                }
            >
                <Main>{children}</Main>
            </SubNavigationLayout>
            <ThemeBackground />
            <AnnouncementIsland />
            <PushOptIn />
            <MusicOrb />
            <Orb floating />
        </div>
    );
}
