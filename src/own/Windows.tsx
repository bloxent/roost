import { useEffect, useRef, useState, type KeyboardEvent, type PointerEvent, type ReactNode } from 'react';
import { ExternalLink, Maximize2, Minimize2, Minus, X } from 'lucide-react';
import { Button, Spinner, cn } from '@pterodactyl/sdk';
import { View, type ServerLayoutModel } from '@pterodactyl/sdk/theme';
import { POPUP, closeWindow, dockWindow, docked, openWindow, windows, type WindowId, type WindowKind } from '../shell/state';
import { parts, type WindowChoice } from '../shell/windowKinds';
import { t } from '../lang';

/** The parts of the panel a window can hold, and how large it opens. */
const kinds: Record<WindowKind, { view: ReactNode; size: [number, number] }> = {
    console: { view: <View name='server.terminal' />, size: [620, 400] },
    numbers: { view: <View name='server.stats' />, size: [420, 300] },
    files: { view: <View name='server.files.manager' />, size: [640, 460] },
    databases: { view: <View name='server.databases' />, size: [560, 380] },
    backups: { view: <View name='server.backups' />, size: [600, 400] },
    schedules: { view: <View name='server.schedules' />, size: [560, 380] },
    people: { view: <View name='server.subusers' />, size: [520, 360] },
    startup: { view: <View name='server.startup.variables' />, size: [600, 440] },
};
const PAGE: [number, number] = [760, 540];
const isKind = (id: WindowId): id is WindowKind => Object.hasOwn(kinds, id);

interface Box {
    x: number;
    y: number;
    w: number;
    h: number;
}
const MIN = { w: 300, h: 180 };
const GAP = 8;
const between = (value: number, low: number, high: number) => Math.min(Math.max(value, low), Math.max(low, high));
/** Always inside the browser window, so its bar can be reached. */
const inside = ({ x, y, w, h }: Box): Box => {
    const width = between(w, MIN.w, innerWidth - 2 * GAP);
    const height = between(h, MIN.h, innerHeight - 2 * GAP);
    return { w: width, h: height, x: between(x, GAP, innerWidth - width - GAP), y: between(y, GAP, innerHeight - height - GAP) };
};
type Side = 'left' | 'right' | 'whole';
const sideOf = ({ clientX: x, clientY: y }: { clientX: number; clientY: number }): Side | null => (y <= 4 ? 'whole' : x <= 4 ? 'left' : x >= innerWidth - 5 ? 'right' : null);
const snapped = (side: Side): Box => {
    const [w, h] = [(innerWidth - 3 * GAP) / 2, innerHeight - 2 * GAP];
    return side === 'whole' ? { x: GAP, y: GAP, w: innerWidth - 2 * GAP, h } : { x: side === 'left' ? GAP : w + 2 * GAP, y: GAP, w, h };
};

const sizeOf = (id: WindowId) => (isKind(id) ? kinds[id].size : PAGE);
function remembered(id: WindowId, place: number): Box {
    const [w, h] = sizeOf(id);
    // On the side the menu does not stand on, so a new window covers none of it.
    const off = 24 + place * 28;
    const start = { x: document.documentElement.dir === 'rtl' ? off : innerWidth - w - off, y: innerHeight - h - off, w, h };
    try {
        const kept = JSON.parse(localStorage.getItem(`roost:window:${id}`) ?? 'null') as Box | null;
        return inside(kept && [kept.x, kept.y, kept.w, kept.h].every(Number.isFinite) ? kept : start);
    } catch {
        return inside(start);
    }
}

/** A whole page of the server. It is the panel once more without anything around the page, so every page works in it as it does alone. */
function Page({ id, path, title, name }: { id: WindowId; path: string; title: string; name: string }) {
    const frame = useRef<HTMLIFrameElement>(null);
    const [state, setState] = useState<'loading' | 'here' | 'refused'>('loading');
    useEffect(() => {
        // A press inside the page is not heard out here, only that the focus went there.
        const front = () => document.activeElement === frame.current && windows.get().at(-1) !== id && openWindow(id);
        const look = () => {
            const [from, to] = [document.documentElement, frame.current?.contentDocument?.documentElement];
            if (!to) return;
            for (const scheme of ['dark', 'light']) to.classList.toggle(scheme, from.classList.contains(scheme));
            to.style.colorScheme = from.style.colorScheme;
        };
        const watch = new MutationObserver(look);
        watch.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        addEventListener('blur', front);
        return () => {
            watch.disconnect();
            removeEventListener('blur', front);
        };
    }, [id]);
    // A refused page has no document this one may read. The empty one every frame begins with says "loaded" too, and tells nothing.
    const loaded = () => setState(!frame.current?.contentDocument ? 'refused' : frame.current.contentDocument.URL === 'about:blank' ? 'loading' : 'here');
    // The page stands long before its last picture is there.
    useEffect(() => {
        if (state !== 'loading') return;
        const timer = setInterval(() => frame.current?.contentDocument?.getElementById('app')?.childElementCount && setState('here'), 150);
        return () => clearInterval(timer);
    }, [state]);
    return (
        <>
            {state === 'loading' && (
                <div className='absolute inset-0 grid place-items-center'>
                    <Spinner size='large' />
                </div>
            )}
            {state === 'refused' && (
                <div role='alert' className='absolute inset-0 flex flex-col items-center justify-center gap-3 p-6 text-center text-sm'>
                    <p>{t('This page does not open inside a window here.')}</p>
                    <Button size='small' color='grey' onClick={() => outside(id, path, name, { w: PAGE[0], h: PAGE[1] })}>
                        {t('Own window')}
                    </Button>
                </div>
            )}
            <iframe ref={frame} name={`${POPUP}-in-${name}-${id}`} title={title} src={path} onLoad={loaded} className={cn('block size-full border-0', state !== 'here' && 'invisible')} />
        </>
    );
}
const outside = (id: WindowId, url: string, server: string, { w, h }: { w: number; h: number }) => {
    if (window.open(url, `${POPUP}-${server}-${id}`, `popup,width=${Math.max(w, 520)},height=${Math.max(h, 420)}`)) closeWindow(id);
};

function Window({ choice: { id, title, path }, place, away, server, hint }: { choice: WindowChoice; place: number; away: boolean; server: ServerLayoutModel; hint: (side: Side | null) => void }) {
    const [box, setBox] = useState(() => remembered(id, place));
    const [side, setSide] = useState<Side | null>(null);
    const from = useRef<{ x: number; y: number; box: Box; sizing: boolean; to: Side | null } | null>(null);
    /** The size it had before it lay at an edge. */
    const free = useRef(box);
    const [moving, setMoving] = useState(false);

    useEffect(() => {
        const fit = () => setBox(side ? snapped(side) : inside);
        addEventListener('resize', fit);
        return () => removeEventListener('resize', fit);
    }, [side]);
    const keep = (next: Box) => {
        try {
            localStorage.setItem(`roost:window:${id}`, JSON.stringify(next));
        } catch {
            // It opens at its usual place next time.
        }
    };
    const snap = (next: Side | null) => {
        if (next && !side) free.current = box;
        setSide(next);
        setBox(next ? snapped(next) : inside(free.current));
    };

    const grab = (sizing: boolean) => ({
        onPointerDown: (event: PointerEvent<HTMLElement>) => {
            if (event.button !== 0 || (event.target as HTMLElement).closest('button')) return;
            event.currentTarget.setPointerCapture(event.pointerId);
            from.current = { x: event.clientX, y: event.clientY, box, sizing, to: null };
            setMoving(true);
        },
        onPointerMove: (event: PointerEvent<HTMLElement>) => {
            const start = from.current;
            if (!start) return;
            const [dx, dy] = [event.clientX - start.x, event.clientY - start.y];
            if (side && !start.sizing) {
                // It comes off the edge under the hand, in the size it had.
                if (Math.hypot(dx, dy) < 8) return;
                const { w, h } = free.current;
                start.box = { w, h, x: start.x - w * ((start.x - box.x) / box.w), y: box.y };
                setSide(null);
            } else if (side) setSide(null);
            setBox(inside(start.sizing ? { ...start.box, w: Math.min(start.box.w + dx, innerWidth - start.box.x - GAP), h: Math.min(start.box.h + dy, innerHeight - start.box.y - GAP) } : { ...start.box, x: start.box.x + dx, y: start.box.y + dy }));
            const to = start.sizing ? null : sideOf(event);
            if (to !== start.to) hint(to);
            start.to = to;
        },
        onLostPointerCapture: () => {
            const start = from.current;
            from.current = null;
            setMoving(false);
            hint(null);
            if (!start) return;
            if (start.to) {
                free.current = start.box;
                setSide(start.to);
                setBox(snapped(start.to));
            } else if (!side) keep(box);
        },
    });
    /** The same moves for people without a mouse. */
    const nudge = (event: KeyboardEvent) => {
        const step = { ArrowLeft: [-24, 0], ArrowRight: [24, 0], ArrowUp: [0, -24], ArrowDown: [0, 24] }[event.key];
        if (!step || event.target !== event.currentTarget) return;
        event.preventDefault();
        setSide(null);
        const next = inside(event.shiftKey ? { ...box, w: box.w + step[0], h: box.h + step[1] } : { ...box, x: box.x + step[0], y: box.y + step[1] });
        setBox(next);
        keep(next);
    };
    const own = path ?? `/server/${encodeURIComponent(server.identifier)}${isKind(id) && parts[id] ? `/${parts[id]}` : ''}`;
    const tool = (label: string, name: string, Icon: typeof X, act: () => void) => (
        <button type='button' aria-label={name} title={label} onClick={act} className={button}>
            <Icon className='size-4' aria-hidden />
        </button>
    );

    return (
        <section
            aria-label={`${title}, ${server.name}`}
            data-window={id}
            onPointerDownCapture={() => !away && windows.get().at(-1) !== id && openWindow(id)}
            className={cn('roost-box roost-enter fixed flex flex-col overflow-hidden shadow-xl', away && 'invisible')}
            inert={away}
            style={{ left: box.x, top: box.y, width: box.w, height: box.h, zIndex: 30 + place }}
        >
            <header
                {...grab(false)}
                onDoubleClick={(event) => !(event.target as HTMLElement).closest('button') && snap(side === 'whole' ? null : 'whole')}
                tabIndex={0}
                aria-label={t('{{name}}. Arrow keys move it, with Shift they change its size.', { name: title })}
                onKeyDown={nudge}
                className='flex shrink-0 cursor-move touch-none items-center gap-1 border-b border-border bg-popover py-1 ps-3 pe-1 text-sm select-none'
            >
                <span className='min-w-0 flex-1 truncate font-medium'>{title}</span>
                {tool(t('Into the dock'), t('Put {{name}} into the dock', { name: title }), Minus, () => dockWindow(id))}
                {side === 'whole' ? tool(t('Smaller'), t('Make {{name}} smaller', { name: title }), Minimize2, () => snap(null)) : tool(t('As large as the screen'), t('Make {{name}} as large as the screen', { name: title }), Maximize2, () => snap('whole'))}
                {tool(t('Own window'), t('Open as a window of the browser'), ExternalLink, () => outside(id, own, server.identifier, box))}
                {tool(t('Close'), t('Close {{name}}', { name: title }), X, () => closeWindow(id))}
            </header>
            <div className={cn('roost-window-body relative min-h-0 flex-1', path ? 'overflow-hidden bg-background' : 'overflow-auto', id === 'console' ? 'flex *:flex-1' : !path && 'p-3', moving && 'pointer-events-none')}>
                {isKind(id) ? kinds[id].view : <Page id={id} path={own} title={title} name={server.identifier} />}
            </div>
            <div {...grab(true)} aria-hidden className='absolute right-0 bottom-0 size-4 cursor-nwse-resize touch-none' />
        </section>
    );
}

const button = 'roost-press flex size-7 cursor-pointer items-center justify-center rounded-sm text-muted-foreground transition-[color,scale] hover:text-foreground';

export default function Windows({ server, choices }: { server: ServerLayoutModel; choices: readonly WindowChoice[] }) {
    const open = windows.use();
    const away = docked.use();
    const [hint, setHint] = useState<Side | null>(null);
    // The order on the page stays, so a window that comes to the front keeps its content.
    const shown = choices.filter(({ id }) => open.includes(id));
    const place = hint && snapped(hint);
    return (
        <>
            {place && <div aria-hidden className='roost-snap fixed' style={{ left: place.x, top: place.y, width: place.w, height: place.h }} />}
            {shown.map((choice) => (
                <Window key={choice.id} choice={choice} place={open.indexOf(choice.id)} away={away.includes(choice.id)} server={server} hint={setHint} />
            ))}
            {away.length > 0 && (
                <div role='group' aria-label={t('Windows in the dock')} className='roost-dock'>
                    {away.flatMap((id) => {
                        const one = shown.find((choice) => choice.id === id);
                        return one ? [
                            <span key={id} className='roost-box flex items-center overflow-hidden p-0.5'>
                                <button type='button' onClick={() => openWindow(id)} title={t('Open again')} className='roost-press max-w-44 cursor-pointer truncate rounded-md px-3 py-1.5 text-sm font-medium transition-[scale] hover:text-accent'>
                                    {one.title}
                                </button>
                                <button type='button' aria-label={t('Close {{name}}', { name: one.title })} title={t('Close')} onClick={() => closeWindow(id)} className={button}>
                                    <X className='size-4' aria-hidden />
                                </button>
                            </span>,
                        ] : [];
                    })}
                </div>
            )}
        </>
    );
}
