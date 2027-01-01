import { soon } from '../../ahead';
import type { KeyboardEvent } from 'react';
import { CopyOnClick, PanelLink, cn } from '@pterodactyl/sdk';
import { Slot, type ServerListItem } from '@pterodactyl/sdk/theme';
import { useLook } from '../../look';
import Fact from '../../shell/Fact';
import Power from '../../shell/Power';
import Region from '../../shell/Region';
import State from '../../shell/StateSign';
import { useFacts } from '../../shell/facts';
import { useNeeds } from '../../shell/signs';
import { useStates } from '../../shell/stateOf';
import { ServerWorld } from '../../world/World';
import { IntoFolder } from './Folders';
import Signs from './Signs';
import { t } from '../../lang';

type Items = { items: readonly ServerListItem[] };
interface Choice extends Items {
    readonly chosen: string | undefined;
    /** After how many ms: a pointer on its way to somewhere else chooses nothing. */
    readonly choose: (uuid: string, wait: number) => void;
}

const to = (item: ServerListItem) => ({ to: '/server/$id', params: { id: item.identifier } }) as const;

/** The arrow keys go from picture to picture, up and down in rows. */
function walk(event: KeyboardEvent<HTMLElement>) {
    if (!event.key.startsWith('Arrow')) return;
    const all = [...event.currentTarget.querySelectorAll<HTMLElement>('.roost-thing')];
    const at = all.indexOf(event.target as HTMLElement);
    if (at < 0) return;
    const tops = all.map((one) => one.getBoundingClientRect().top);
    const columns = Math.max(1, tops.filter((top) => Math.abs(top - tops[0]) < 4).length);
    const ahead = getComputedStyle(event.currentTarget).direction === 'rtl' ? -1 : 1;
    const next = all[at + ({ ArrowLeft: -ahead, ArrowRight: ahead, ArrowUp: -columns, ArrowDown: columns }[event.key] ?? 0)];
    if (!next) return;
    event.preventDefault();
    next.focus();
    next.scrollIntoView({ block: 'nearest', inline: 'nearest' });
}

/** Where a server can be reached, and in which place it stands. */
function Where({ item }: { item: ServerListItem }) {
    const look = useLook();
    return (
        <p className='roost-where flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground tabular-nums empty:hidden'>
            <Region node={item.server.attributes.node} />
            {look.showNode && <span>{item.server.attributes.node}</span>}
            {look.showAddress && (item.address ? <CopyOnClick text={item.address}><span data-address='' className='relative cursor-pointer hover:text-foreground'>{item.address}</span></CopyOnClick> : t('No address'))}
            {look.showDescription && item.description && <span dir='auto' className='truncate'>{item.description}</span>}
        </p>
    );
}

/** Everything about the chosen one, beside or under the pictures. */
function Chosen({ item, picture = false }: { item: ServerListItem; picture?: boolean }) {
    const word = useStates()(item);
    const facts = useFacts(item);
    return (
        <section aria-label={item.name} aria-live='polite' className='roost-about'>
            {picture && <span className='roost-picture relative block aspect-video overflow-hidden'><ServerWorld server={item.server} state={word} width={900} className='absolute inset-0' /></span>}
            <div className='roost-about-name min-w-0'>
                <h2 dir='auto' className='truncate leading-tight font-bold'>{item.name}</h2>
                <div className='mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1'>
                    <State state={word} className='px-0 text-sm' />
                    <Signs item={item} plain />
                </div>
                <Where item={item} />
            </div>
            <Slot name='dashboard.serverRow.before' data={item.server} />
            {facts.length > 0 && <div className='roost-about-facts'>{facts.map((fact) => <Fact key={fact.id} fact={fact} server={item.uuid} large />)}</div>}
            <div className='roost-about-keys flex flex-wrap items-center gap-2.5'>
                <PanelLink {...soon} destination={to(item)} className='roost-key px-6' data-tone='main'>{t('Open')}</PanelLink>
                <Power item={item} large />
                <IntoFolder item={item} />
            </div>
            <Slot name='dashboard.serverRow.after' data={item.server} />
        </section>
    );
}

function Choices({ items, chosen, choose, kind }: Choice & { kind: 'cover' | 'slot' | 'still' }) {
    const wordOf = useStates();
    return (
        <ul className={`roost-${kind}s`} onKeyDown={walk}>
            {items.map((item) => (
                <li key={item.uuid} data-glide={item.uuid} data-id={item.identifier} data-on={item.uuid === chosen} data-off={wordOf(item) === 'offline' ? '' : undefined}>
                    <PanelLink
                        {...soon}
                        destination={to(item)}
                        aria-label={item.name}
                        aria-current={item.uuid === chosen ? 'true' : undefined}
                        className={`roost-thing roost-${kind}`}
                        onPointerEnter={(event) => event.pointerType === 'mouse' && choose(item.uuid, 140)}
                        onFocus={() => choose(item.uuid, 0)}
                    >
                        <ServerWorld server={item.server} state={wordOf(item)} width={400} className='absolute inset-0' />
                    </PanelLink>
                    <span dir='auto' aria-hidden className='roost-thing-name block truncate text-sm'>{item.name}</span>
                </li>
            ))}
        </ul>
    );
}

const pickedOf = (items: readonly ServerListItem[], chosen: string | undefined) => items.find((one) => one.uuid === chosen) ?? items[0];

/** Covers beside each other like on a console. What is chosen stands large below them. */
export function Covers(choice: Choice) {
    const item = pickedOf(choice.items, choice.chosen);
    return item ? <div className='roost-shelf'><Choices {...choice} chosen={item.uuid} kind='cover' /><Chosen item={item} /></div> : null;
}

/** Even slots like in a bag, and at the end what the chosen one is and can do. */
export function Bag(choice: Choice) {
    const item = pickedOf(choice.items, choice.chosen);
    return item ? <div className='roost-bag'><Choices {...choice} chosen={item.uuid} kind='slot' /><Chosen item={item} picture /></div> : null;
}

/** Rooms before a match: who is there comes first. */
export function Rooms({ items }: Items) {
    return <ul className='roost-rooms'>{items.map((item) => <Room key={item.uuid} item={item} />)}</ul>;
}
function Room({ item }: { item: ServerListItem }) {
    const word = useStates()(item);
    const facts = useFacts(item);
    const { people } = useNeeds(item);
    return (
        <li data-glide={item.uuid} data-id={item.identifier} className='roost-room roost-line-of' data-off={word === 'offline' ? '' : undefined}>
            <Slot name='dashboard.serverRow.before' data={item.server} />
            <span className='roost-room-band relative block overflow-hidden'><ServerWorld server={item.server} state={word} width={1000} className='absolute inset-0' /></span>
            <div className='roost-room-in'>
                <div className='min-w-0 flex-1'>
                    <PanelLink {...soon} dir='auto' destination={to(item)} className='roost-row-link block truncate text-xl font-bold text-foreground no-underline'>{item.name}</PanelLink>
                    <Where item={item} />
                </div>
                {people !== null && <p className='roost-crowd' title={t('People on it')}><b className='tabular-nums'>{people}</b> <span>{t('People on it')}</span></p>}
            </div>
            {/* One seat for everybody who is there. Many people are a number, not a crowd of dots. */}
            {!!people && people <= 40 && <span className='roost-seats' aria-hidden>{Array.from({ length: people }, (_, at) => <i key={at} />)}</span>}
            {facts.length > 0 && <div className='roost-room-facts'>{facts.map((fact) => <Fact key={fact.id} fact={fact} server={item.uuid} />)}</div>}
            <Slot name='dashboard.serverRow.metrics.after' data={item.server} />
            <div className='roost-room-foot'>
                <span className='flex flex-1 flex-wrap items-center gap-x-4'><State state={word} className='px-0 text-sm' /><Signs item={item} plain /></span>
                <span className='relative flex gap-2'><Power item={item} /><IntoFolder item={item} /></span>
            </div>
            <Slot name='dashboard.serverRow.after' data={item.server} />
        </li>
    );
}

/** One calm column: a small picture, the name, and how it is doing. */
export function Column({ items }: Items) {
    return <ul className='roost-column'>{items.map((item) => <Entry key={item.uuid} item={item} />)}</ul>;
}
function Entry({ item }: { item: ServerListItem }) {
    const word = useStates()(item);
    const facts = useFacts(item);
    return (
        <li data-glide={item.uuid} data-id={item.identifier} className='roost-entry roost-line-of'>
            <Slot name='dashboard.serverRow.before' data={item.server} />
            <span className='roost-entry-picture roost-picture relative block shrink-0 overflow-hidden'><ServerWorld server={item.server} state={word} width={400} className='absolute inset-0' /></span>
            <div className='min-w-0 flex-[1_1_12rem]'>
                <PanelLink {...soon} dir='auto' destination={to(item)} className='roost-row-link block truncate text-xl font-bold text-foreground no-underline'>{item.name}</PanelLink>
                <div className='mt-1 flex flex-wrap items-center gap-x-4'><State state={word} className='px-0 text-sm' /><Signs item={item} plain /></div>
                <Where item={item} />
            </div>
            <span className='relative flex gap-2'><Power item={item} /><IntoFolder item={item} /></span>
            {facts.length > 0 && <div className={cn('roost-entry-facts')}>{facts.map((fact) => <Fact key={fact.id} fact={fact} server={item.uuid} />)}</div>}
            <Slot name='dashboard.serverRow.after' data={item.server} />
        </li>
    );
}

/** Slices over the whole height of the window. The one you are on opens wide, like when choosing who to play. */
export function Slices(choice: Choice) {
    const on = pickedOf(choice.items, choice.chosen);
    return (
        <ul className='roost-slices roost-bleed' onKeyDown={walk}>
            {choice.items.map((item) => <Slice key={item.uuid} item={item} on={item === on} choose={choice.choose} />)}
        </ul>
    );
}
function Slice({ item, on, choose }: { item: ServerListItem; on: boolean; choose: Choice['choose'] }) {
    const word = useStates()(item);
    return (
        <li data-glide={item.uuid} data-id={item.identifier} data-on={on} data-off={word === 'offline' ? '' : undefined} className='roost-slice roost-line-of' onPointerEnter={(event) => event.pointerType === 'mouse' && choose(item.uuid, 90)}>
            <ServerWorld server={item.server} state={word} width={1000} className='roost-slice-art' />
            {on ? <Chosen item={item} /> : (
                <PanelLink {...soon} destination={to(item)} className='roost-row-link roost-thing roost-slice-name' onFocus={() => choose(item.uuid, 0)}>
                    <State state={word} className='px-0 text-sm' />
                    <strong dir='auto' className='truncate'>{item.name}</strong>
                </PanelLink>
            )}
        </li>
    );
}

/** The chosen one fills the window, the others wait as stills below it. */
export function Cinema(choice: Choice) {
    const item = pickedOf(choice.items, choice.chosen);
    const wordOf = useStates();
    return item ? (
        <div className='roost-cinema roost-bleed'>
            <span className='roost-cinema-art' key={item.uuid}><ServerWorld server={item.server} state={wordOf(item)} width={1900} className='absolute inset-0' /></span>
            <Chosen item={item} />
            <Choices {...choice} chosen={item.uuid} kind='still' />
        </div>
    ) : null;
}

/** Pictures from edge to edge, the first one twice as large. */
export function Wall({ items }: Items) {
    return <ul className='roost-wall roost-bleed' onKeyDown={walk}>{items.map((item) => <Brick key={item.uuid} item={item} />)}</ul>;
}
function Brick({ item }: { item: ServerListItem }) {
    const word = useStates()(item);
    return (
        <li data-glide={item.uuid} data-id={item.identifier} data-off={word === 'offline' ? '' : undefined} className='roost-brick roost-line-of'>
            <Slot name='dashboard.serverRow.before' data={item.server} />
            <span className='roost-brick-art'><ServerWorld server={item.server} state={word} width={1000} className='absolute inset-0' /></span>
            <div className='roost-brick-foot'>
                <div className='min-w-0 flex-1'>
                    <PanelLink {...soon} dir='auto' destination={to(item)} className='roost-row-link roost-thing block truncate font-bold text-foreground no-underline'>{item.name}</PanelLink>
                    <div className='flex flex-wrap items-center gap-x-4'><State state={word} className='px-0 text-sm' /><Signs item={item} plain /></div>
                </div>
                <span className='relative flex gap-2'><Power item={item} /><IntoFolder item={item} /></span>
            </div>
            <Slot name='dashboard.serverRow.after' data={item.server} />
        </li>
    );
}

/** Every server has a lane, and what it uses right now is how far it is. */
export function Lanes({ items }: Items) {
    return <ul className='roost-lanes'>{items.map((item) => <Lane key={item.uuid} item={item} />)}</ul>;
}
function Lane({ item }: { item: ServerListItem }) {
    const word = useStates()(item);
    const facts = useFacts(item);
    return (
        <li data-glide={item.uuid} data-id={item.identifier} data-off={word === 'offline' ? '' : undefined} className='roost-lane roost-line-of'>
            <Slot name='dashboard.serverRow.before' data={item.server} />
            <span className='roost-lane-art'><ServerWorld server={item.server} state={word} width={1000} className='absolute inset-0' /></span>
            <div className='roost-lane-name min-w-0'>
                <PanelLink {...soon} dir='auto' destination={to(item)} className='roost-row-link block truncate font-bold text-foreground no-underline'>{item.name}</PanelLink>
                <div className='flex flex-wrap items-center gap-x-4'><State state={word} className='px-0 text-sm' /><Signs item={item} plain /></div>
                <Where item={item} />
            </div>
            <div className='roost-lane-facts'>{facts.map((fact) => <Fact key={fact.id} fact={fact} server={item.uuid} />)}</div>
            <span className='relative flex gap-2'><Power item={item} /><IntoFolder item={item} /></span>
            <Slot name='dashboard.serverRow.after' data={item.server} />
        </li>
    );
}

/** A path that goes from server to server. Each of them is a place on it, the next one a little higher or lower. */
export function Trail({ items }: Items) {
    return <ul className='roost-trail'>{items.map((item) => <Stop key={item.uuid} item={item} />)}</ul>;
}
function Stop({ item }: { item: ServerListItem }) {
    const word = useStates()(item);
    const facts = useFacts(item);
    return (
        <li data-glide={item.uuid} data-id={item.identifier} data-off={word === 'offline' ? '' : undefined} className='roost-stop'>
            <Slot name='dashboard.serverRow.before' data={item.server} />
            <div className='roost-stop-box roost-line-of'>
                <span className='roost-stop-art'><ServerWorld server={item.server} state={word} width={640} className='absolute inset-0' /></span>
                <div className='roost-stop-in'>
                    <PanelLink {...soon} dir='auto' destination={to(item)} className='roost-row-link block truncate font-bold text-foreground no-underline'>{item.name}</PanelLink>
                    <div className='flex flex-wrap items-center gap-x-4'><State state={word} className='px-0 text-sm' /><Signs item={item} plain /></div>
                    <Where item={item} />
                    {facts.length > 0 && <div className='roost-stop-facts'>{facts.map((fact) => <Fact key={fact.id} fact={fact} server={item.uuid} />)}</div>}
                    <span className='relative flex gap-2'><Power item={item} /><IntoFolder item={item} /></span>
                </div>
            </div>
            <Slot name='dashboard.serverRow.after' data={item.server} />
        </li>
    );
}
