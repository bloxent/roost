import { http, httpErrorToHuman, toast } from '@pterodactyl/sdk';
import { shared } from './shared';

/** The menu of a server as one person has it: the ids of entries and "group:files" in their order, and what they put under Other. */
export interface OwnMenu {
    readonly order: readonly string[];
    readonly other: readonly string[];
}
export interface Place {
    readonly flag: string | null;
    readonly name: string | null;
}
/** What the panel sends along with the page about whoever is signed in, see php/Mine.php. */
const page = (globalThis as { SiteConfiguration?: { roost?: { menu?: OwnMenu; pins?: string[]; blur?: boolean; places?: Record<string, Place> } } }).SiteConfiguration?.roost ?? {};

export const ownMenu = shared<OwnMenu | null>(page.menu ?? null);
/** The servers somebody pinned in the bar, by uuid. */
export const pins = shared<readonly string[]>(page.pins ?? []);
export const blurred = shared(page.blur === true);
/** Where a machine is, by its name. Undefined when the owner said nothing about it. */
export const placeOf = (node: string | null | undefined): Place | undefined => (page.places && Object.hasOwn(page.places, node ?? '') ? page.places[node!] : undefined);

export const OWN = '/api/client/extensions/roost';
/** Shows a choice at once and keeps it with the account. When that fails, everything is as before and the person hears why. */
export function keep<T>(store: { get: () => T; set: (next: T) => void }, next: T, send: () => Promise<unknown>): void {
    const before = store.get();
    store.set(next);
    send().catch((cause: unknown) => {
        if (store.get() === next) store.set(before);
        toast.error(httpErrorToHuman(cause));
    });
}
export const keepMenu = (next: OwnMenu | null) => keep(ownMenu, next, () => http.put(`${OWN}/menu`, next ?? { order: [], other: [] }));
export const keepPins = (next: readonly string[]) => keep(pins, next, () => http.put(`${OWN}/pins`, { servers: next }));
export const keepBlur = (next: boolean) => keep(blurred, next, () => http.put(`${OWN}/blur`, { on: next }));
