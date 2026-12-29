import { useEffect, useState } from 'react';
import { ChevronDown, Menu } from 'lucide-react';
import { Icon, usePanelLocation, type SubNavigationItemState } from '@pterodactyl/sdk';
import { Navigation, NavigationLink, useActiveNavItem, type NavItem } from '@pterodactyl/sdk/theme';

interface Props {
    items: readonly NavItem[];
    renderItem: (item: NavItem, state: SubNavigationItemState) => React.ReactNode;
    label?: string;
}

/**
 * Mobile-only accordion navigation (same pattern as the admin sidebar): one button
 * showing the current page, tap to reveal the list. Desktop keeps the tab row.
 */
export default function MobileSubNav({ items, renderItem, label = 'Menu' }: Props) {
    const [open, setOpen] = useState(false);
    const { pathname } = usePanelLocation();
    const current = useActiveNavItem(items);

    useEffect(() => {
        setOpen(false);
    }, [pathname]);

    return (
        <div className='alfa-mnav' data-open={open ? 'true' : 'false'}>
            <button
                type='button'
                className='alfa-mnav-toggle'
                onClick={() => setOpen((value) => !value)}
                aria-expanded={open}
                aria-controls='alfa-mnav-list'
            >
                <Icon icon={Menu} className='alfa-mnav-ic' aria-hidden />
                <span className='alfa-mnav-label'>{current?.label ?? label}</span>
                <Icon icon={ChevronDown} className='alfa-mnav-chev' aria-hidden />
            </button>
            <nav id='alfa-mnav-list' className='alfa-mnav-list' aria-label={label}>
                <Navigation items={items}>
                    {(item, state) => (
                        <NavigationLink item={item} className='alfa-mnav-item'>
                            {renderItem(item, { ...state, placement: 'menu' })}
                        </NavigationLink>
                    )}
                </Navigation>
            </nav>
        </div>
    );
}
