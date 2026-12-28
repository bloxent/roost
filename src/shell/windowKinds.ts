import type { ServerLayoutModel } from '@pterodactyl/sdk/theme';
import type { Content } from '../content';
import { areaItems, pathOf } from '../menu/entries';
import { inList, plansOf } from '../menu/plans';
import type { WindowId, WindowKind } from './state';
import { t } from '../lang';

/** Parts of a server that are small enough for a window of their own, and the page each belongs to. */
export const parts: Readonly<Record<WindowKind, string>> = { console: '', numbers: '', files: 'files', databases: 'databases', backups: 'backups', schedules: 'schedules', people: 'users', startup: 'startup' };
const titleOf = (kind: WindowKind) => ({ console: t('Console'), numbers: t('Numbers'), files: t('Files'), databases: t('Databases'), backups: t('Backups'), schedules: t('Schedules'), people: t('People'), startup: t('Startup') })[kind];

export interface WindowChoice {
    readonly id: WindowId;
    readonly title: string;
    /** The address of a whole page. The other windows hold a part of the panel and need none. */
    readonly path?: string;
}
/** Everything of a server that can be a window: only what this person sees in its menu, as the owner has it. `shows`: the pages of extensions that are there on this server. */
export function windowsFor(server: ServerLayoutModel, { hidden }: Pick<Content, 'hidden'>, shows: ReadonlySet<string>): WindowChoice[] {
    const items = areaItems({ ...server, kind: 'server' });
    const ids = new Set(items.map((item) => (item.id === 'index' ? '' : item.id)));
    const small = (Object.keys(parts) as WindowKind[]).filter((kind) => ids.has(parts[kind])).map((kind) => ({ id: kind, title: titleOf(kind) }));
    const taken = new Set<string>(['index', 'admin', ...Object.values(parts)]);
    const pages = inList(items.filter((item) => !taken.has(item.id) && !hidden.includes(`server:${item.id}`) && (!item.extensionId || shows.has(item.id))), plansOf(server.server));
    return [...small, ...pages.map((item) => ({ id: `page:${item.id}` as const, title: t(item.name ?? item.label), path: pathOf(item.from) }))];
}
