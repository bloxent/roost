import { arranged } from '../arranged';
import type { Fold, Layout, Placed } from './places';
import type { OwnMenu } from '../shell/mine';

/** The key of a group among the ids of entries. */
export const groupKey = (id: string) => `group:${id}`.slice(0, 90);
export const OTHER = 'person-other';

/** What stays where it is: the way to the console. Without it somebody could hide the page they start from. */
export const fixed = (id: string) => id === 'index';

/** A menu the way one person arranged it. What the owner arranged comes first; nothing is lost, it only moves to the group Other. */
export function personal<T extends { readonly id: string }>(menu: Layout<T>, mine: OwnMenu | null, title: string): Layout<T> {
    if (!mine) return menu;
    const away = (one: Placed<T>) => mine.other.includes(one.id) && !fixed(one.id);
    const stays = (list: readonly Placed<T>[]) => list.filter((one) => !away(one));
    const other = [...menu.top, ...menu.folds.flatMap(({ items }) => items)].filter(away);
    const folds = arranged(menu.folds.map((fold) => ({ ...fold, id: groupKey(fold.id), was: fold.id })), mine.order).map(({ was, ...fold }): Fold<T> => ({ ...fold, id: was, items: arranged(stays(fold.items), mine.order) }));
    const top = stays(menu.top);
    // A group with one page left needs no opening, as everywhere in the menu.
    const alone = folds.flatMap(({ items }) => (items.length === 1 ? items : []));
    const rest = arranged([...top.filter((one) => !fixed(one.id)), ...alone], mine.order);
    return {
        ...menu,
        top: [...top.filter((one) => fixed(one.id)), ...rest],
        folds: [...folds.filter(({ items }) => items.length > 1), ...(other.length ? [{ id: OTHER, title, icon: 'ellipsis', items: arranged(other, mine.other) }] : [])],
    };
}
