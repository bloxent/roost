import { useRef, useState, type KeyboardEvent } from 'react';
import { ArrowDown, ArrowUp, Eye, EyeOff, GripVertical } from 'lucide-react';
import { Button, Dialog, cn } from '@pterodactyl/sdk';
import { arranged } from '../arranged';
import { useSort } from '../board/drag';
import { fixed, groupKey } from '../menu/personal';
import Icon from '../shell/Icon';
import { keepMenu, ownMenu } from '../shell/mine';
import { t } from '../lang';

/** An entry or a group as the dialog shows it, with the name and icon it has in the menu. */
export interface Shown {
    readonly id: string;
    readonly name: string;
    readonly icon: string | null;
}
export interface Part {
    readonly id: string;
    readonly name: string;
    readonly icon: string | null;
    readonly items: readonly Shown[];
}
const tool = 'roost-press flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-lg text-muted-foreground transition-[color,scale] hover:text-foreground disabled:cursor-default disabled:opacity-40';
const move = (ids: readonly string[], id: string, step: number) => {
    const [from, to] = [ids.indexOf(id), ids.indexOf(id) + step];
    if (to < 0 || to >= ids.length) return ids;
    const next = [...ids];
    next.splice(to, 0, ...next.splice(from, 1));
    return next;
};

/** The entries of one part: dragged at the handle, or moved with the arrow keys on it. */
function List({ name, items, away, onSort, onPut, say }: { name: string; items: readonly Shown[]; away: boolean; onSort: (ids: readonly string[]) => void; onPut: (id: string) => void; say: (text: string) => void }) {
    const box = useRef<HTMLUListElement>(null);
    const ids = useSort(box, items.map((one) => one.id), ':scope > li', onSort, GRIP);
    const press = (event: KeyboardEvent, one: Shown) => {
        const step = { ArrowUp: -1, ArrowDown: 1 }[event.key];
        if (!step) return;
        event.preventDefault();
        const next = move(ids, one.id, step);
        if (next === ids) return;
        onSort(next);
        say(t('{{name}}, place {{part}} of {{all}}', { name: one.name, part: next.indexOf(one.id) + 1, all: next.length }));
    };
    return (
        <ul ref={box} aria-label={name} className='space-y-1'>
            {arranged(items, ids).map((one) => (
                <li key={one.id} className='flex items-center gap-1 rounded-lg border border-border bg-card ps-1 pe-1'>
                    <button type='button' data-grip='' aria-label={t('Move {{name}}. The arrow keys move it up and down.', { name: one.name })} onKeyDown={(event) => press(event, one)} className={cn(tool, 'cursor-grab touch-none')}>
                        <GripVertical className='size-4' aria-hidden />
                    </button>
                    <Icon name={one.icon} size={18} />
                    <span className='min-w-0 flex-1 truncate ps-1.5 text-sm'>{one.name}</span>
                    <button type='button' title={away ? t('Back to its place') : t('Put under Other')} aria-label={away ? t('Put {{name}} back to its place', { name: one.name }) : t('Put {{name}} under Other', { name: one.name })} onClick={() => onPut(one.id)} className={tool}>
                        {away ? <Eye className='size-4' aria-hidden /> : <EyeOff className='size-4' aria-hidden />}
                    </button>
                </li>
            ))}
        </ul>
    );
}
const GRIP = { mouse: '[data-grip]', touch: '[data-grip]' };

/** Everybody arranges the menu of their servers for themselves. What they do not need goes under Other, and never away. */
export default function MenuDialog({ parts, onClose }: { parts: readonly Part[]; onClose: () => void }) {
    const kept = ownMenu.get();
    const [order, setOrder] = useState<readonly string[]>(kept?.order ?? []);
    const [other, setOther] = useState<readonly string[]>(kept?.other ?? []);
    const [said, setSaid] = useState('');
    const all = parts.flatMap(({ items }) => items).filter((one) => !fixed(one.id));
    const shown = arranged(parts.map((part) => ({ ...part, id: groupKey(part.id) })), order);
    const groups = shown.filter(({ id }) => id !== groupKey(''));
    /** Puts these ids in this order and leaves every other one where it stands. What had no place yet gets the one it is shown at. */
    const sort = (ids: readonly string[]) => {
        const now = shown.flatMap((part) => [part.id, ...arranged(part.items, order).map((one) => one.id)]);
        // Entries of other servers and extensions keep what was said about them.
        const known = [...now, ...order.filter((id) => !now.includes(id))];
        const next = [...ids];
        setOrder(known.map((id) => (ids.includes(id) ? next.shift()! : id)));
    };
    const put = (id: string) => setOther(other.includes(id) ? other.filter((one) => one !== id) : [...other, id]);
    const save = () => {
        keepMenu(order.length || other.length ? { order: order.slice(0, 120), other: other.slice(0, 120) } : null);
        onClose();
    };
    const under = arranged(all.filter((one) => other.includes(one.id)), other);

    return (
        <Dialog open onClose={onClose} title={t('Your menu')} description={t('Only for you, on every server.')}>
            <div className='space-y-5'>
                {shown.map((part) => {
                    const items = arranged(part.items.filter((one) => !fixed(one.id) && !other.includes(one.id)), order);
                    if (!items.length) return null;
                    const named = part.id !== groupKey('');
                    const at = groups.findIndex((one) => one.id === part.id);
                    const step = (by: number) => {
                        sort(move(groups.map((one) => one.id), part.id, by));
                        setSaid(t('{{name}}, place {{part}} of {{all}}', { name: part.name, part: at + by + 1, all: groups.length }));
                    };
                    return (
                        <section key={part.id} aria-label={named ? part.name : t('On top')}>
                            <div className='mb-1.5 flex min-h-9 items-center gap-1'>
                                <h3 className='min-w-0 flex-1 truncate text-sm font-bold'>{named ? part.name : t('On top')}</h3>
                                {named && groups.length > 1 && (
                                    <>
                                        <button type='button' disabled={at === 0} aria-label={t('Move {{name}} up', { name: part.name })} title={t('Up')} onClick={() => step(-1)} className={tool}>
                                            <ArrowUp className='size-4' aria-hidden />
                                        </button>
                                        <button type='button' disabled={at === groups.length - 1} aria-label={t('Move {{name}} down', { name: part.name })} title={t('Down')} onClick={() => step(1)} className={tool}>
                                            <ArrowDown className='size-4' aria-hidden />
                                        </button>
                                    </>
                                )}
                            </div>
                            <List name={part.name || t('On top')} items={items} away={false} onSort={sort} onPut={put} say={setSaid} />
                        </section>
                    );
                })}
                <section aria-label={t('Other')}>
                    <h3 className='mb-1.5 flex min-h-9 items-center text-sm font-bold'>{t('Other')}</h3>
                    {under.length ? (
                        <List name={t('Other')} items={under} away onSort={(ids) => setOther([...ids, ...other.filter((id) => !ids.includes(id))])} onPut={put} say={setSaid} />
                    ) : (
                        <p className='rounded-lg border border-dashed border-border px-4 py-3 text-sm text-muted-foreground'>{t('What you rarely use can go here. It stays in the menu, folded at the end.')}</p>
                    )}
                </section>
            </div>
            <p role='status' className='sr-only'>{said}</p>
            <Dialog.Footer>
                <Button color='grey' disabled={!order.length && !other.length} onClick={() => (setOrder([]), setOther([]))}>
                    {t('As it was')}
                </Button>
                <Button onClick={save}>{t('Save')}</Button>
            </Dialog.Footer>
        </Dialog>
    );
}
