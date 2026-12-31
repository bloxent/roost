/*
 * "@pterodactyl/sdk" for the shop. The buttons and fields are the panel's own ones, so that Loupe is the same on both sides; what asks the panel
 * for something asks the shop. Only what the files of Loupe take from the panel is here: a missing name fails the build.
 */
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import { registerSkins } from '@/themes/skins';
import { classicSkins } from '@pterodactyl/sdk-skins';
import { cssOf, type Rule } from '../../src/rules';
import { loadLines } from './lines';
import { menuCss } from './menu';
import { given } from './panel';

registerSkins('classic', classicSkins as never);

export { default as Button } from '@/components/elements/Button';
export { default as Spinner } from '@/components/elements/Spinner';
export { default as NamedIcon, loadIconNames } from '@/components/elements/NamedIcon';
export { TextInput as Input, TextArea } from '@/components/form/controls';
export { default as Switch } from '@/components/ui/Switch';
export { default as Select } from '@/components/ui/Select';
export { Dialog } from '@/components/elements/dialog';
export { cn } from '@/lib/cn';
export { toast };

class Refused extends Error {}
const PANEL = '/api/admin/extensions/roost';
async function ask(method: string, url: string, body?: unknown): Promise<{ data: never }> {
    if (!url.startsWith(PANEL)) throw new Refused('This is not in the shop.');
    let send = body;
    // The page for everybody gets finished styles from the shop, before anything is painted.
    if (url === `${PANEL}/content`) {
        const lists = body as { rules: Rule[]; hidden: string[]; order: Record<string, string[]>; icons: Record<string, string> };
        await loadLines(lists);
        send = { ...lists, css: [...cssOf(lists.rules), ...menuCss(lists)] };
    }
    const form = send instanceof FormData;
    const answer = await fetch(given().url + url.slice(PANEL.length), {
        method: method === 'GET' ? 'GET' : 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': given().token, ...(method === 'GET' || method === 'POST' ? {} : { 'X-HTTP-Method-Override': method }), ...(send === undefined || form ? {} : { 'Content-Type': 'application/json' }) },
        body: send === undefined ? undefined : form ? (send as FormData) : JSON.stringify(send),
    });
    const data: unknown = answer.status === 204 ? null : await answer.json().catch(() => null);
    if (!answer.ok) throw new Refused((data as { message?: string } | null)?.message || `The shop answered with ${answer.status}.`);
    return { data: data as never };
}
export const http = {
    get: (url: string) => ask('GET', url),
    post: (url: string, body?: unknown) => ask('POST', url, body ?? {}),
    put: (url: string, body?: unknown) => ask('PUT', url, body ?? {}),
    patch: (url: string, body?: unknown) => ask('PATCH', url, body ?? {}),
    delete: (url: string) => ask('DELETE', url, {}),
};
export const httpErrorToHuman = (cause: unknown): string => (cause instanceof Refused ? cause.message : 'The shop did not answer.');

export const usePanelLocation = () => ({ pathname: location.pathname });
let going: string | null = null;
/** One page after the other: two at once arrive in any order, and the wrong one may be last. */
export const usePanelNavigate = () => async ({ to }: { to: string }) => {
    const shop = (window as { Livewire?: { navigate?: (to: string) => void } }).Livewire;
    if (!shop?.navigate) return location.assign(to);
    if (going !== null) return void (going = to);
    going = to;
    document.addEventListener('livewire:navigated', () => {
        const next = going;
        going = null;
        if (next !== null && next !== to) shop.navigate!(next);
    }, { once: true });
    shop.navigate(to);
};
export const resolvePanelDestination = (one: unknown) => ({ pathname: String(one) });
export const useServerResources = () => ({ data: undefined });
export const bytesToString = (bytes: number) => `${Math.round(bytes / 1048576)} MiB`;
export const PanelLink = ({ to, children, ...more }: { to: string; children?: ReactNode }) => <a href={to} {...more}>{children}</a>;
export const PageContentBlock = ({ children }: { children?: ReactNode }) => <>{children}</>;
export const ProgressBar = () => null;
