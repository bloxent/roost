/** Where addresses stand in a text: numbers of machines, names with a port, and e-mail. Better one too many than one that a stream shows. */
const V4 = String.raw`(?:(?:25[0-5]|2[0-4]\d|1?\d?\d)\.){3}(?:25[0-5]|2[0-4]\d|1?\d?\d)(?:\/\d{1,2})?(?::\d{1,5})?`;
/** Full, or shortened with "::". A time such as 12:30:45 has too few parts. */
const V6 = String.raw`\[?(?:(?:[0-9a-f]{1,4}:){7}[0-9a-f]{1,4}|(?:[0-9a-f]{1,4}:){1,7}:(?:[0-9a-f]{1,4}(?::[0-9a-f]{1,4}){0,6})?|::(?:ffff:)?[0-9a-f]{1,4}(?::[0-9a-f]{1,4}){0,6})(?:\/\d{1,3})?(?:\](?::\d{1,5})?)?`;
const NAME = String.raw`(?:[\p{L}\p{N}](?:[\p{L}\p{N}-]{0,61}[\p{L}\p{N}])?\.)+\p{L}[\p{L}\p{N}-]{1,62}`;
const HOST = String.raw`(?:${NAME}|localhost):\d{2,5}`;
const MAIL = String.raw`[\p{L}\p{N}._%+-]{1,64}@${NAME}`;
const all = new RegExp(String.raw`(?<![\p{L}\p{N}.:-])(?:${V4}|${V6}|${HOST})(?![\p{L}\p{N}]|\.\d|:\d)|(?<![\p{L}\p{N}])${MAIL}`, 'giu');

/** Names of machines seen with a port once: they are blurred without it too. */
const names = new Set<string>();
/** Tells a name that is an address, such as that of the open server. */
export function learn(address: string | null | undefined): boolean {
    const name = address?.replace(/:\d+$/, '').toLowerCase();
    if (!name || !new RegExp(`^${NAME}$`, 'iu').test(name) || names.has(name) || names.size >= 1000) return false;
    names.add(name);
    return true;
}
const FIELD = /^(?:fqdn|ip|ip_alias|alias|host|hostname|address|domain)$/;
/** Learns the names of machines from an answer of the panel: a list of nodes names them without a port. Whether there was a new one. */
export function learnFrom(answer: unknown): boolean {
    let fresh = false;
    let left = 20_000;
    const walk = (one: unknown, deep: number) => {
        if (typeof one !== 'object' || one === null || deep > 8) return;
        for (const [key, value] of Object.entries(one)) {
            if (left-- < 0) return;
            if (typeof value === 'string') fresh = (FIELD.test(key) && learn(value)) || fresh;
            else walk(value, deep + 1);
        }
    };
    walk(answer, 0);
    return fresh;
}
export function addressesIn(text: string): [from: number, to: number][] {
    // Nothing without one of these is an address, and most texts of a page have none.
    if (text.length < 5 || !/[.:@]/.test(text)) return [];
    const found: [number, number][] = [];
    for (const { 0: one, index } of text.matchAll(all)) {
        found.push([index, index + one.length]);
        if (/:\d+$/.test(one)) learn(one);
    }
    const low = names.size ? text.toLowerCase() : '';
    for (const name of names)
        for (let at = low.indexOf(name); at >= 0; at = low.indexOf(name, at + name.length)) {
            if (/[\p{L}\p{N}]/u.test(low[at - 1] ?? '') || /[\p{L}\p{N}]/u.test(low[at + name.length] ?? '')) continue;
            if (!found.some(([from, to]) => at < to && at + name.length > from)) found.push([at, at + name.length]);
        }
    return found.sort((a, b) => a[0] - b[0]);
}
