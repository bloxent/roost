import { useLayoutEffect } from 'react';
import { preview } from '../look';
import { blurred } from './mine';
import { shared } from './shared';

/** Changes when the blur starts and ends: the console draws itself anew then. */
export const veilOn = shared(false);
/** Whether addresses are blurred: "wait" until the code for it is here, then "on". */
const MARK = 'roostBlur';
let asked: Promise<typeof import('../own/blur')> | null = null;
let wanted = false;

/** Blurs every address on the page, or stops it. Until the code for it has come the page shows nothing, so that no address is seen even for a moment. */
export function veil(on: boolean): void {
    if (on === wanted) return;
    wanted = on;
    const { dataset } = document.documentElement;
    if (!on) {
        delete dataset[MARK];
        void asked?.then(({ stop }) => {
            if (wanted) return;
            stop();
            veilOn.set(false);
        });
        return;
    }
    dataset[MARK] = 'wait';
    asked ??= import('../own/blur');
    asked.then(
        ({ start }) => {
            if (!wanted) return;
            start();
            veilOn.set(true);
            dataset[MARK] = 'on';
        },
        () => {
            // Without its code only the addresses of Roost itself can be blurred. The page must stay of use.
            asked = null;
            if (wanted) dataset[MARK] = 'part';
        }
    );
}

const admin = (pathname: string) => /^\/panel(\/|$)/.test(pathname);
/** What the person wants, and in the admin area what the owner wants there. */
export const veiled = (pathname: string, owner: boolean) => !preview && (blurred.get() || (owner && admin(pathname)));

export function useVeil(pathname: string, owner: boolean): void {
    const mine = blurred.use();
    useLayoutEffect(() => veil(veiled(pathname, owner)), [pathname, owner, mine]);
}
/** Before the page is drawn for the first time. */
export function startVeil(): void {
    const page = (globalThis as { SiteConfiguration?: { theme?: { settings?: { blurAdmin?: unknown } } } }).SiteConfiguration;
    veil(veiled(location.pathname, page?.theme?.settings?.blurAdmin === true));
}
