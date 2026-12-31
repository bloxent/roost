import { Suspense, lazy, useEffect } from 'react';
import { createPortal } from 'react-dom';
import { AppWindow } from 'lucide-react';
import { CopyOnClick, DropdownMenu, DropdownMenuItem, usePanelLocation } from '@pterodactyl/sdk';
import { Main, Slot, View, type ViewProps } from '@pterodactyl/sdk/theme';
import { PageBoard } from '../board/Board';
import { useContent } from '../content';
import { useLook } from '../look';
import { shown } from '../menu/shown';
import Tabs from '../menu/Tabs';
import Wears from '../menu/Wears';
import Back from '../shell/Back';
import State from '../shell/StateSign';
import Region from '../shell/Region';
import { placeOf } from '../shell/mine';
import { isFramed, isPopup, openWindow, serverHere, serverPlaces, visit, windows as open } from '../shell/state';
import { veilOn } from '../shell/veil';
import { windowsFor } from '../shell/windowKinds';
import { useWide } from '../shell/useMedia';
import { ServerWorld } from '../world/World';
import { late, t } from '../lang';

const Windows = lazy(() => import('../own/Windows'));

/** Above every page of a server: its world, its name and the power keys. Large where you land, low on the other pages. */
export default function ServerFrame({ model, children }: ViewProps<'layout.server'>) {
    late.use();
    const look = useLook();
    const windows = useWide() && look.windows && model.conflict === null && !isPopup();
    const { pathname } = usePanelLocation();
    const home = pathname.replace(/\/+$/, '').endsWith(model.identifier);
    const state = model.conflict ?? model.state;
    const { uuid, limits, node } = model.server.attributes;
    const content = useContent();
    const seen = shown.use();
    const choices = windows ? windowsFor(model, content, seen.ids) : [];
    const some = open.use().length > 0;
    useEffect(() => {
        serverHere.set({ uuid, cpu: limits.cpu ?? 0, memory: limits.memory ?? 0, disk: limits.disk ?? 0 });
        return () => serverHere.set(null);
    }, [uuid, limits.cpu, limits.memory, limits.disk]);

    useEffect(() => {
        visit.set({ uuid, id: model.identifier, name: model.name });
        return () => visit.set(null);
    }, [uuid, model.identifier, model.name]);
    // The names of this server's machines are addresses without a port beside them too.
    const veiled = veilOn.use();
    useEffect(() => {
        if (!veiled) return;
        const { sftp_details: sftp, relationships } = model.server.attributes;
        const { allocations } = relationships ?? {};
        const list = allocations && 'data' in allocations ? allocations.data : [];
        void import('../own/blur').then(({ know }) => know([sftp?.ip, ...list.flatMap(({ attributes: one }) => [one.ip_alias, one.ip])]));
    }, [veiled, model.server]);

    const [before, after] = [serverPlaces.before.use(), serverPlaces.after.use()];
    const world = <ServerWorld server={model.server} state={state} width={1900} className='absolute inset-0' />;
    const keys = (
        <div className='flex flex-wrap items-center gap-2.5 pb-[3px]'>
            {windows && (
                <DropdownMenu
                    className='w-52'
                    triggerClassName='roost-key min-w-[4.75rem] px-2.5 h-[4.25rem] flex-col'
                    triggerContent={
                        <>
                            <AppWindow className='size-5' aria-hidden />{' '}{t('Windows')}
                        </>
                    }
                >
                    {choices.map(({ id, title }) => (
                        <DropdownMenuItem key={id} onClick={() => openWindow(id)}>
                            {title}
                        </DropdownMenuItem>
                    ))}
                </DropdownMenu>
            )}
            {/* No power keys while the server is installed, moved or suspended. */}
            {model.conflict === null && <View name='server.power' />}
        </div>
    );

    const wide = useWide();
    // Beside the page there is only room where the page is made of blocks. Everywhere else, and on a phone, these are a low row.
    const kind = home && !isFramed() ? look.head : 'slim';
    const half = kind === 'half' && wide && !isPopup();
    const foot = look.head === 'band' && wide && !isPopup() && !isFramed();
    const places = model.server.attributes.relationships?.allocations;
    const main = places && 'data' in places ? places.data.find((one) => one.attributes.is_default)?.attributes : undefined;
    const address = main ? `${main.ip_alias || main.ip}:${main.port}` : null;
    const named = (size: string) => (
        <div className='roost-named min-w-0'>
            <h1 dir='auto' className={`truncate leading-tight font-bold ${size}`}>{model.name}</h1>
            <div className='mt-1 flex flex-wrap items-center gap-x-4 gap-y-1'>
                <State state={state} className='px-0 text-sm' />
                <Region node={node} />
                {address && !foot && <CopyOnClick text={address}><span data-address='' className='cursor-pointer text-sm text-muted-foreground tabular-nums hover:text-foreground'>{address}</span></CopyOnClick>}
            </div>
        </div>
    );
    const picture = (className: string) => <span className={`roost-picture relative block overflow-hidden ${className}`}>{world}</span>;
    const tabs = !isPopup() && <Tabs model={model} />;
    const back = (!isPopup() || isFramed()) && <Back area={{ ...model, kind: 'server' }} />;
    const more = (
        <>
            {windows && some && <Suspense><Windows server={model} choices={choices} /></Suspense>}
            {before && createPortal(<Slot name='server.navigation.before' data={model.server} />, before)}
            {after && createPortal(<Slot name='server.navigation.after' data={model.server} />, after)}
            {foot && (
                <div className='roost-startbar' role='group' aria-label={model.name}>
                    <div className='page-width'>
                        {named('text-xl')}
                        {address && <CopyOnClick text={address}><span data-address='' className='cursor-pointer text-lg font-bold tabular-nums'>{address}</span></CopyOnClick>}
                        {keys}
                    </div>
                </div>
            )}
        </>
    );

    if (half)
        return (
            <Main>
                <div className='roost-half page-width'>
                    <header>
                        {picture('roost-half-picture')}
                        {named('text-3xl')}
                        {keys}
                    </header>
                    <div className='min-w-0'>
                        {tabs}
                        {back}
                        <PageBoard>{children}</PageBoard>
                    </div>
                </div>
                {more}
            </Main>
        );

    return (
        <Main>
            {!isFramed() && <header className='page-width mt-4 sm:mt-6' data-head={look.head}>
                {kind === 'line' ? (
                    <div className='roost-title-row'>{picture('size-24 shrink-0')}{named('roost-huge')}{keys}</div>
                ) : kind === 'beside' ? (
                    <div className='roost-beside'>{picture('min-h-64')}<div className='roost-panel'>{named('text-4xl')}{keys}</div></div>
                ) : kind === 'sheet' ? (
                    <div className='roost-sheet'><Wears area={{ ...model, kind: 'server' }} />{picture('min-h-56')}<div className='roost-panel'>{named('text-3xl')}{keys}</div></div>
                ) : kind === 'band' ? (
                    <>{picture('h-32')}{!foot && <div className='roost-title-row mt-4'>{named('text-3xl')}{keys}</div>}</>
                ) : kind === 'wide' ? (
                    <div className='roost-wide'>{picture('roost-wide-picture roost-bleed')}<div className='roost-panel'>{named('roost-huge')}{keys}</div></div>
                ) : kind === 'middle' ? (
                    <div className='roost-middle'>{picture('size-28')}{named('text-4xl')}{keys}</div>
                ) : foot ? null : look.head === 'plate' ? (
                    <div className='roost-head flex flex-col justify-end p-3 sm:p-4' data-small={!home}>
                        {world}
                        <div className='roost-head-state absolute start-4 top-4 flex flex-wrap items-center gap-2 sm:start-5 sm:top-5' data-small={!home}>
                            <State state={state} />
                            <Region node={node} className='roost-plate px-2.5 py-1 font-medium text-foreground empty:hidden' />
                        </div>
                        <div className='relative mt-14 flex flex-wrap items-end justify-between gap-3 sm:mt-0'>
                            <h1 dir='auto' className={`roost-plate max-w-full min-w-0 truncate px-5 font-bold ${home ? 'py-3 text-2xl sm:text-3xl' : 'mt-10 py-2.5 text-xl'}`}>{model.name}</h1>
                            {keys}
                        </div>
                    </div>
                ) : (
                    <div className='roost-head flex flex-col' data-small={!home} data-slim={look.head !== 'bar'}>
                        {look.head === 'bar' && <div className='relative min-h-16 flex-1'>{world}</div>}
                        <div className='relative flex flex-wrap items-center justify-between gap-x-6 gap-y-3 bg-card px-4 py-3 sm:px-5'>
                            <div className='flex min-w-0 items-center gap-4'>
                                {look.head !== 'bar' && <span className='roost-picture relative size-14 shrink-0 overflow-hidden'>{world}</span>}
                                <div className='min-w-0'>
                                    <h1 dir='auto' className={`truncate leading-tight font-bold ${home ? 'text-2xl' : 'text-xl'}`}>{model.name}</h1>
                                    {/* Without a place the state stands alone, exactly as high as it always was. */}
                                    {placeOf(node) ? (
                                        <div className='flex flex-wrap items-center gap-x-4'>
                                            <State state={state} className='px-0' />
                                            <Region node={node} />
                                        </div>
                                    ) : (
                                        <State state={state} className='px-0' />
                                    )}
                                </div>
                            </div>
                            {keys}
                        </div>
                    </div>
                )}
            </header>}
            {tabs}
            {back}
            <PageBoard>{children}</PageBoard>
            {more}
        </Main>
    );
}
