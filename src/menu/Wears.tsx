import { Navigation, NavigationLink } from '@pterodactyl/sdk/theme';
import { EntryIcon, useEntries } from '../shell/AreaMenu';
import { fitting } from '../shell/fitting';
import { soon } from '../ahead';
import { t } from '../lang';
import { areaItems, entryId, type Area } from './entries';

/** The first pages of a server as slots: what it wears. Every one is in the menu too. */
export default function Wears({ area }: { area: Extract<Area, { kind: 'server' }> }) {
    const items = useEntries('server', areaItems(area)).slice(1, 10);
    const icons = fitting(items);
    return (
        <nav aria-label={area.name} className='roost-wears'>
            <Navigation items={items.map((item) => item.from)}>
                {(from, { badge }) => {
                    const id = entryId(from);
                    return (
                        <NavigationLink item={from} {...soon} className='roost-wear'>
                            <EntryIcon entry={`server:${id}`} icon={icons[id] ?? from.icon} />
                            <span className='block max-w-full truncate'>{t(from.label)}</span>
                            {badge}
                        </NavigationLink>
                    );
                }}
            </Navigation>
        </nav>
    );
}
