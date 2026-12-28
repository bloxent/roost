import { useEffect, useRef } from 'react';
import { Pin, PinOff } from 'lucide-react';
import { PanelLink, cn, http, usePanelLocation } from '@pterodactyl/sdk';
import { soon } from '../ahead';
import { person } from '../menu/used';
import { dot } from '../shell/dot';
import { useKept } from '../shell/kept';
import { OWN, keepPins, pins } from '../shell/mine';
import { shared } from '../shell/shared';
import { visit, type Visit } from '../shell/state';
import { stateWord } from '../shell/StateSign';
import { t } from '../lang';

/** A server somebody was on, and the page of it they left. */
interface Been extends Visit {
    /** After the id of the server: "/files", or nothing. */
    readonly page: string;
}
interface Told extends Visit {
    readonly state: string | null;
}
const LAST = 8;
const MOST = 12;
const read = (kept: string | null): Been[] => {
    try {
        const list: unknown = JSON.parse(kept ?? '[]');
        return Array.isArray(list) ? list.filter((one): one is Been => [one?.uuid, one?.id, one?.name, one?.page].every((part) => typeof part === 'string')).slice(0, LAST + MOST) : [];
    } catch {
        return [];
    }
};
/** What the panel said last. It outlives a change of the page. */
const told = shared<{ readonly key: string; readonly at: number; readonly servers: readonly Told[] }>({ key: '', at: 0, servers: [] });

/** Pinned servers and those used last, above every page: one press leads back to where one was on them. */
export default function ServerBar() {
    const [kept, keep] = useKept(`been:${person.uuid.slice(0, 8)}`);
    const been = read(kept);
    const pinned = pins.use();
    const here = visit.use();
    const { servers, key: known } = told.use();
    const { pathname, search } = usePanelLocation() as { pathname: string; search?: unknown };
    const box = useRef<HTMLElement>(null);

    // Written down while one is on a page, so the way back is right however one leaves.
    useEffect(() => {
        if (!here) return;
        const [, area, id, ...rest] = pathname.replace(/\/+$/, '').split('/');
        if (area !== 'server' || id !== here.id) return;
        const now: Been = { ...here, page: rest.length ? `/${rest.join('/')}` : '' };
        const old = been.find((one) => one.uuid === here.uuid);
        // One that is there already keeps its place, so nothing moves under the hand.
        const list = old ? been.map((one) => (one === old ? now : one)) : [now, ...been];
        const room = list.filter((one) => !pinned.includes(one.uuid)).slice(0, LAST);
        const next = JSON.stringify(list.filter((one) => pinned.includes(one.uuid) || room.includes(one)));
        if (next !== kept) keep(next);
    }, [here, pathname, search]);

    const uuids = [...pinned, ...been.map((one) => one.uuid).filter((uuid) => !pinned.includes(uuid))].slice(0, MOST + LAST);
    const key = uuids.join();
    useEffect(() => {
        if (!key) return;
        let end = false;
        const ask = () => {
            if (document.hidden || (told.get().key === key && Date.now() - told.get().at < 25_000)) return;
            told.set({ ...told.get(), key, at: Date.now() });
            http.get<{ servers: Told[] }>(`${OWN}/bar`, { params: { servers: key.split(',') } }).then(
                ({ data }) => {
                    if (end) return;
                    told.set({ key, at: Date.now(), servers: data.servers });
                    // Gone, or no longer open to this person.
                    const left = read(localStorage.getItem(`roost:been:${person.uuid.slice(0, 8)}`)).filter((one) => !key.includes(one.uuid) || data.servers.some(({ uuid }) => uuid === one.uuid));
                    keep(left.length ? JSON.stringify(left) : null);
                },
                () => undefined
            );
        };
        const first = setTimeout(ask, 300);
        const timer = setInterval(ask, 30_000);
        document.addEventListener('visibilitychange', ask);
        return () => {
            end = true;
            clearTimeout(first);
            clearInterval(timer);
            document.removeEventListener('visibilitychange', ask);
        };
    }, [key]);
    useEffect(() => {
        // Its answer must not become the answer of the effect: newer browsers give a promise back.
        box.current?.querySelector('[data-here]')?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }, [here?.uuid]);

    const list = uuids.flatMap((uuid) => {
        const now = servers.find((one) => one.uuid === uuid);
        const last = been.find((one) => one.uuid === uuid);
        if (known === key && servers.length && !now && here?.uuid !== uuid) return [];
        return now || last ? [{ uuid, id: now?.id ?? last!.id, name: now?.name ?? last!.name, state: now?.state ?? null, asked: now !== undefined, page: last?.page ?? '' }] : [];
    });
    const isPinned = here !== null && pinned.includes(here.uuid);

    return (
        <nav ref={box} aria-label={t('Your servers')} className='roost-bar'>
            <ul className='flex min-w-0 flex-1 items-center gap-1.5'>
                {list.map((one) => {
                    const word = one.asked ? (stateWord(one.state ?? 'unknown') ?? (one.state ? one.state.replaceAll('_', ' ') : t('No answer from its machine'))) : t('Checking');
                    return (
                        <li key={one.uuid} className='shrink-0'>
                            <PanelLink {...soon} destination={{ to: `/server/${one.id}${one.page}` as '/' }} data-here={one.uuid === here?.uuid ? '' : undefined} aria-current={one.uuid === here?.uuid ? 'true' : undefined} title={`${one.name}, ${word}`} className='roost-bar-one'>
                                <span className={cn('size-2 shrink-0 rounded-[2px]', one.asked && one.state ? dot(one.state) : 'bg-border')} role='img' aria-label={word} />
                                <span dir='auto' className='max-w-40 truncate'>{one.name}</span>
                                {pinned.includes(one.uuid) && <Pin className='size-3 shrink-0 text-muted-foreground' aria-label={t('Pinned')} />}
                            </PanelLink>
                        </li>
                    );
                })}
            </ul>
            {here && (
                <button
                    type='button'
                    disabled={!isPinned && pinned.length >= MOST}
                    aria-pressed={isPinned}
                    title={isPinned ? t('Unpin') : t('Pin')}
                    aria-label={isPinned ? t('Unpin {{name}}', { name: here.name }) : t('Pin {{name}}', { name: here.name })}
                    onClick={() => keepPins(isPinned ? pinned.filter((uuid) => uuid !== here.uuid) : [...pinned, here.uuid])}
                    className='roost-press flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-muted-foreground transition-[color,scale] hover:text-foreground disabled:cursor-default disabled:opacity-40'
                >
                    {isPinned ? <PinOff className='size-4' aria-hidden /> : <Pin className='size-4' aria-hidden />}
                </button>
            )}
        </nav>
    );
}
