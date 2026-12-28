import type { ServerListItem } from '@pterodactyl/sdk/theme';
import type { Block, BoardName } from '../board/blocks';
import { shared } from './shared';

export { shared };

/** Opens the panel's own search, once its button is on the page. */
export const search = shared<(() => void) | null>(null);
/** Whether the studio lies over the page. */
export const designer = shared(false);

/** What the designer lends the pages while somebody arranges them. Null the rest of the time. */
export interface Arranger {
    /** Blocks of pages can be moved too, not only entries of the menu. */
    readonly blocks: boolean;
    readonly setBoard: (name: BoardName, blocks: readonly Block[]) => void;
    readonly setOrder: (area: string, ids: readonly string[]) => void;
}
export const arranger = shared<Arranger | null>(null);
/** The board on the page right now, and the block somebody picked on it. */
export const board = shared<BoardName | null>(null);
export const picked = shared<string | null>(null);

/** The frame of the open server tells the bar of servers which one it is. */
export interface Visit {
    readonly uuid: string;
    /** Its part of the address. */
    readonly id: string;
    readonly name: string;
}
export const visit = shared<Visit | null>(null);
/** Whether somebody arranges the menu of their servers. */
export const ordering = shared(false);

export type WindowKind = 'console' | 'numbers' | 'files' | 'databases' | 'backups' | 'schedules' | 'people' | 'startup';
/** A window: one of these, or any other page of the server as "page:" with the id of its entry in the menu. */
export type WindowId = WindowKind | `page:${string}`;
/** The open windows, the one on top last. */
export const windows = shared<readonly WindowId[]>([]);
/** Those of them that lie in the dock. What is in them goes on. */
export const docked = shared<readonly WindowId[]>([]);
export const openWindow = (kind: WindowId) => {
    docked.set(docked.get().filter((one) => one !== kind));
    windows.set([...windows.get().filter((one) => one !== kind), kind]);
};
export const dockWindow = (kind: WindowId) => docked.set([...docked.get().filter((one) => one !== kind), kind]);
export const closeWindow = (kind: WindowId) => {
    docked.set(docked.get().filter((one) => one !== kind));
    windows.set(windows.get().filter((one) => one !== kind));
};

/** A page opened as a window of the browser shows no menu. */
export const POPUP = 'roost-popup';
export const isPopup = () => window.name.startsWith(POPUP);
/** A page inside a floating window: not even the head of the server is there, it stands around the window already. */
export const isFramed = () => isPopup() && window.parent !== window;

/** What the list of servers shows, for blocks that count them. */
export const totals = shared<{ readonly servers: number; readonly items: readonly ServerListItem[] } | null>(null);
/** Where the menu of a server keeps room for extensions. The frame of the server fills it, because only there they hear the server. */
export const serverPlaces = { before: shared<HTMLElement | null>(null), after: shared<HTMLElement | null>(null) };
/** The server whose pages are open, with its limits: MiB, and percent of one core. */
export const serverHere = shared<{ readonly uuid: string; readonly cpu: number; readonly memory: number; readonly disk: number } | null>(null);
