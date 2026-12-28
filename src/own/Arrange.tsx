import { useRef, useState, type KeyboardEvent } from 'react';
import { ArrowUpToLine, GripVertical } from 'lucide-react';
import { Button, cn, http, httpErrorToHuman, queryClient, toast } from '@pterodactyl/sdk';
import { View, type ServerListItem } from '@pterodactyl/sdk/theme';
import { arranged } from '../arranged';
import { useSort } from '../board/drag';
import { useLook } from '../look';
import { OWN } from '../shell/mine';
import { forget, putInOrder, send } from '../shell/order';
import { useStates } from '../shell/stateOf';
import { stateWord } from '../shell/StateSign';
import { dot } from '../shell/dot';
import { ServerWorld } from '../world/World';
import { t } from '../lang';

/** With a mouse a server is dragged anywhere, with a finger at its handle: everywhere else the finger scrolls. */
const GRIP = { touch: '[data-grip]' };
const again = () => queryClient.invalidateQueries({ predicate: ({ queryKey: [one] }) => (one as { _id?: string } | undefined)?._id === 'clientListClientServers' });

/** The servers of a list or a folder while somebody puts them in order. Nothing opens now, so a press never leads away. */
export default function Arrange({ items, tiles, pages }: { items: readonly ServerListItem[]; tiles: boolean; /** The list goes on on other pages. */ pages: boolean }) {
    const look = useLook();
    const wordOf = useStates();
    const box = useRef<HTMLUListElement>(null);
    const [said, setSaid] = useState('');
    const ids = useSort(box, items.map((one) => one.uuid), ':scope > li', (next) => putInOrder(next), GRIP);
    const list = arranged(items.map((item) => ({ id: item.uuid, item })), ids).map(({ item }) => item);

    const press = (event: KeyboardEvent<HTMLElement>, item: ServerListItem) => {
        const from = ids.indexOf(item.uuid);
        const cells = [...box.current!.children];
        const top = cells[0].getBoundingClientRect().top;
        const columns = tiles ? Math.max(1, cells.filter((one) => Math.abs(one.getBoundingClientRect().top - top) < 4).length) : 1;
        const way = getComputedStyle(box.current!).direction === 'rtl' ? -1 : 1;
        const step = { ArrowLeft: -way, ArrowRight: way, ArrowUp: -columns, ArrowDown: columns, Home: -from, End: ids.length - 1 - from }[event.key];
        if (step === undefined) return;
        event.preventDefault();
        const to = from + step;
        if (!step || to < 0 || to >= ids.length) return;
        const next = [...ids];
        next.splice(to, 0, ...next.splice(from, 1));
        putInOrder(next);
        setSaid(t('{{name}}, place {{part}} of {{all}}', { name: item.name, part: to + 1, all: ids.length }));
        const button = event.currentTarget;
        // Where it lies now may be outside of the window.
        requestAnimationFrame(() => (button.focus(), button.scrollIntoView({ block: 'nearest' })));
    };
    const first = (item: ServerListItem) => send().then(() => http.put(`${OWN}/order`, { servers: [item.uuid], first: true })).then(again).then(forget, (cause: unknown) => toast.error(httpErrorToHuman(cause)));
    const handle = (item: ServerListItem) => (
        <button type='button' data-grip='' aria-label={t('Move {{name}}. The arrow keys move it.', { name: item.name })} title={t('Move')} onKeyDown={(event) => press(event, item)} className={cn('flex size-10 shrink-0 cursor-grab touch-none items-center justify-center rounded-lg', tiles && 'roost-key')}>
            <GripVertical className='size-4' aria-hidden />
        </button>
    );
    const front = (item: ServerListItem) =>
        pages && (
            <Button size='small' color='grey' title={t('To the front of all')} aria-label={t('Put {{name}} in front of all servers', { name: item.name })} onClick={() => void first(item)}>
                <ArrowUpToLine className='size-4' aria-hidden />
            </Button>
        );

    return (
        <>
            <ul ref={box} className={tiles ? 'roost-worlds roost-order' : 'roost-order space-y-2'}>
                {list.map((item) =>
                    tiles ? (
                        <li key={item.uuid} className='roost-tile'>
                            <div inert className='min-w-0 flex-1'>
                                <View name='dashboard.serverCard' server={item.server} />
                            </div>
                            <div className='absolute end-3 top-3 flex gap-2'>
                                {front(item)}
                                {handle(item)}
                            </div>
                        </li>
                    ) : (
                        <li key={item.uuid} className='roost-box flex min-h-14 items-center gap-3 px-2 py-2'>
                            {handle(item)}
                            {(look.rowPicture || look.servers === 'rows') && look.servers !== 'list' && (
                                <span className='h-10 w-14 shrink-0 overflow-hidden rounded-md'>
                                    <ServerWorld server={item.server} state={wordOf(item)} width={560} />
                                </span>
                            )}
                            <span className={cn('size-2.5 shrink-0 rounded-[3px]', dot(wordOf(item)))} role='img' aria-label={stateWord(wordOf(item)) ?? wordOf(item)} />
                            <span dir='auto' className='min-w-0 flex-1 truncate font-bold'>{item.name}</span>
                            {front(item)}
                        </li>
                    )
                )}
            </ul>
            <p role='status' className='sr-only'>{said}</p>
        </>
    );
}

/** Forgets the own order: the list is as the panel has it. */
export async function asPanel(): Promise<void> {
    try {
        await send();
        await http.delete(`${OWN}/order`);
        await again();
        forget();
    } catch (cause) {
        toast.error(httpErrorToHuman(cause));
    }
}
