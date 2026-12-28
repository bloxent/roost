import { useEffect } from 'react';
import { http } from '@pterodactyl/sdk';
import type { ServerListItem } from '@pterodactyl/sdk/theme';
import { preview, useLook } from '../look';
import { OWN } from './mine';
import { shared } from './shared';
import { useStates } from './stateOf';
import { t } from '../lang';

/** What the panel knows about servers that need somebody, see php/Signs.php: when it happened, or how many. */
interface Sign {
    readonly crash?: number;
    readonly backup?: number;
    readonly ends?: number;
    readonly people?: number;
}
const signs = shared<Readonly<Record<string, Sign>>>({});
const EVERY = 60_000;

/** Asks once for all servers of the page, after it shows, and again while somebody looks at it. */
export function useSignsOf(servers: readonly ServerListItem[]): void {
    const { showNeeds, showPeople } = useLook();
    const on = (showNeeds || showPeople) && !preview;
    // Another order is no other question.
    const key = on ? servers.map((one) => one.uuid).sort().join() : '';
    useEffect(() => {
        if (!key) return;
        let last = 0;
        let end = false;
        const ask = () => {
            if (document.hidden || Date.now() - last < EVERY - 1000) return;
            last = Date.now();
            http.get<{ signs: Record<string, Sign> }>(`${OWN}/signs`, { params: { servers: key.split(',') } }).then(
                ({ data }) => !end && signs.set(data.signs),
                // The list is of use without it, and the next look comes in a minute.
                () => undefined
            );
        };
        const first = setTimeout(ask, 400);
        const timer = setInterval(ask, EVERY);
        document.addEventListener('visibilitychange', ask);
        return () => {
            end = true;
            clearTimeout(first);
            clearInterval(timer);
            document.removeEventListener('visibilitychange', ask);
        };
    }, [key]);
}

export interface Need {
    readonly id: 'crash' | 'disk' | 'backup' | 'ends';
    readonly text: string;
    readonly bad: boolean;
}
/** Why somebody should look at a server, the most urgent first, and how many people are on it. */
export function useNeeds(item: ServerListItem | { uuid: string; state: ServerListItem['state'] }): { needs: readonly Need[]; people: number | null } {
    const { showNeeds, showPeople } = useLook();
    const sign = signs.use()[item.uuid] ?? NOTHING;
    const word = useStates()(item as ServerListItem);
    const { state } = item;
    const disk = state.kind === 'ready' && state.disk.limit > 0 ? state.disk.value / state.disk.limit : 0;
    const days = sign.ends === undefined ? 0 : Math.ceil((sign.ends * 1000 - Date.now()) / 86_400_000);
    const needs: (Need | false)[] = showNeeds
        ? [
              // Started again since then: nobody has to do anything.
              sign.crash !== undefined && word === 'offline' && { id: 'crash', text: t('Crashed'), bad: true },
              disk >= 0.9 && { id: 'disk', text: disk >= 1 ? t('Disk full') : t('Disk nearly full'), bad: disk >= 0.97 },
              sign.backup !== undefined && { id: 'backup', text: t('Backup failed'), bad: true },
              sign.ends !== undefined && { id: 'ends', text: days > 1 ? t('Ends in {{count}} days', { count: days }, 'Ends in {{count}} day') : days === 1 ? t('Ends within a day') : t('Ended'), bad: days <= 1 },
          ]
        : [];
    return { needs: needs.filter((one): one is Need => Boolean(one)), people: showPeople && word === 'running' ? (sign.people ?? null) : null };
}
const NOTHING: Sign = {};
