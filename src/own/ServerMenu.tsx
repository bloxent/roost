import type { ServerLayoutModel } from '@pterodactyl/sdk/theme';
import { arranged, useContent } from '../content';
import { areaItems, type Area } from '../menu/entries';
import { inList, plansOf } from '../menu/plans';
import { shown } from '../menu/shown';
import type { Menu } from '../menu/useMenu';
import { fitting } from '../shell/fitting';
import { t } from '../lang';
import MenuDialog, { type Part } from './MenuDialog';

/** Everything in the menu of this server, in the groups it would stand in without anybody's own order. */
export default function ServerMenu({ area, menu, onClose }: { area: Extract<Area, { kind: 'server' }>; menu: Menu | null; onClose: () => void }) {
    const { order, hidden, icons } = useContent();
    const seen = shown.use();
    if (menu) {
        const named = (one: Menu['base']['top'][number]) => ({ id: one.id, name: one.name === one.label ? one.name : t(one.name), icon: one.face });
        const parts: Part[] = [{ id: '', name: '', icon: null, items: menu.base.top.map(named) }, ...menu.base.folds.map((fold) => ({ id: fold.id, name: t(fold.title), icon: fold.icon, items: fold.items.map(named) }))];
        return <MenuDialog parts={parts} onClose={onClose} />;
    }
    const about: ServerLayoutModel['server'] = area.server;
    const entries = arranged(areaItems(area), order.server).filter((item) => !hidden.includes(`server:${item.id}`) && (!item.extensionId || seen.ids.has(item.id)));
    const fits = fitting(entries);
    const items = inList(entries, plansOf(about), !!order.server?.length).map((one) => ({ id: one.id, name: t(one.name ?? one.label), icon: icons[`server:${one.id}`] ?? one.face ?? fits[one.id] ?? null }));
    return <MenuDialog parts={[{ id: '', name: '', icon: null, items }]} onClose={onClose} />;
}
