import { NavigationLabel, SubNavigation, SubNavigationLayout, type SubNavigationItemState } from '@pterodactyl/sdk';
import { Main, Slot, type NavItem, type ViewProps } from '@pterodactyl/sdk/theme';
import Orb from '../components/Orb';
import MusicOrb from '../components/MusicOrb';
import AnnouncementIsland from '../components/AnnouncementIsland';
import PushOptIn from '../components/PushOptIn';
import ThemeBackground from '../components/ThemeBackground';
import MobileSubNav from '../components/MobileSubNav';

const renderRowItem = (item: NavItem, state: SubNavigationItemState) => (
    <NavigationLabel
        label={item.label}
        group={item.group}
        icon={item.extensionId === undefined ? null : item.icon}
        badge={state.badge}
    />
);

const renderMobileItem = (item: NavItem, state: SubNavigationItemState) => (
    <NavigationLabel label={item.label} group={item.group} icon={item.icon} badge={state.badge} />
);

export default function AccountLayout({ model, className, children }: ViewProps<'layout.account'>) {
    return (
        <div className='alfa-shell'>
            <SubNavigationLayout
                className={className}
                navigation={
                    <>
                        <MobileSubNav items={model.nav.items} renderItem={renderMobileItem} label='Navigasi akun' />
                        <div className='alfa-subnav-desktop'>
                            <SubNavigation
                                items={model.nav.items}
                                renderItem={renderRowItem}
                                before={<Slot name='account.navigation.before' />}
                                after={<Slot name='account.navigation.after' />}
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
