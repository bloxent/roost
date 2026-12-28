import { http, httpErrorToHuman, toast } from '@pterodactyl/sdk';
import type { ServerListItem } from '@pterodactyl/sdk/theme';
import { arranged } from '../arranged';
import { OWN } from './mine';
import { shared } from './shared';

/** Whether somebody puts their servers in order right now. */
export const sorting = shared(false);
/** An order that was made on this page and that the panel's list does not have yet. `from`: the list as it was then. */
const made = shared<{ readonly from: string; readonly order: readonly string[] } | null>(null);
const keyOf = (servers: readonly ServerListItem[]) => servers.map((one) => one.uuid).join();
let now: readonly ServerListItem[] = [];

/** The servers of this page in one's own order, at once and not only when the panel was asked again. */
export function useOrdered(servers: readonly ServerListItem[]): readonly ServerListItem[] {
    const own = made.use();
    now = servers;
    // The panel's list is another one since: it knows better, whether it has this order or a newer one.
    if (!own || own.from !== keyOf(servers)) return servers;
    return arranged(servers.map((item) => ({ id: item.uuid, item })), own.order).map(({ item }) => item);
}

let timer = 0;
let waiting: string[][] = [];
/** These servers share the places they have. Every other one stays where it is, as in php/Mine.php. */
export function putInOrder(ids: readonly string[]): void {
    const from = keyOf(now);
    const before = made.get()?.from === from ? made.get()!.order : now.map((one) => one.uuid);
    const next = [...ids];
    made.set({ from, order: before.map((uuid) => (ids.includes(uuid) ? next.shift()! : uuid)) });
    // Several steps with the keys are one question. Lists of two folders are two.
    waiting = [...waiting.filter((one) => !one.some((uuid) => ids.includes(uuid))), [...ids]];
    clearTimeout(timer);
    timer = window.setTimeout(send, 500);
}
/** The panel's list is the right one again. What was not sent yet is dropped. */
export function forget(): void {
    clearTimeout(timer);
    waiting = [];
    made.set(null);
}
export function send(): Promise<void> {
    clearTimeout(timer);
    const lists = waiting;
    waiting = [];
    return lists.reduce<Promise<unknown>>((last, servers) => last.then(() => http.put(`${OWN}/order`, { servers })), Promise.resolve()).then(() => undefined, (cause: unknown) => {
        made.set(null);
        toast.error(httpErrorToHuman(cause));
    });
}
// A page that goes takes its questions along, unless the browser is told to finish them.
addEventListener('pagehide', () => {
    clearTimeout(timer);
    const token = decodeURIComponent(/(?:^|; )XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1] ?? '');
    for (const servers of waiting.splice(0)) void fetch(`${OWN}/order`, { method: 'PUT', keepalive: true, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': token }, body: JSON.stringify({ servers }) }).catch(() => undefined);
});
