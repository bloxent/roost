import { queryClient } from '@pterodactyl/sdk';
import { addressesIn, learn, learnFrom } from './addresses';
import { veilCanvas } from './canvas';

/**
 * Blurs addresses wherever they stand on the page, those in pages of extensions too. The page itself is not changed: the browser is told which letters to
 * draw blurred. What new texts bring is looked through before it is drawn for the first time.
 */
const NAME = 'roost-address';
const marks = 'highlights' in CSS && typeof Highlight === 'function' ? new Highlight() : null;
const ranges = new Map<Text, Range[]>();
const ATTR = 'data-roost-veil';
const skip = 'script, style, noscript';

function read(text: Text): void {
    const old = ranges.get(text);
    if (old) {
        old.forEach((one) => marks!.delete(one));
        ranges.delete(text);
    }
    const parent = text.parentElement;
    if (!parent || parent.closest(skip)) return;
    const found = addressesIn(text.data);
    if (!marks) return void (found.length ? parent.setAttribute(ATTR, '') : parent.hasAttribute(ATTR) && parent.removeAttribute(ATTR));
    if (!found.length) return;
    ranges.set(
        text,
        found.map(([from, to]) => {
            const range = document.createRange();
            range.setStart(text, from);
            range.setEnd(text, to);
            marks.add(range);
            return range;
        })
    );
}
type Field = HTMLInputElement | HTMLTextAreaElement;
const field = (one: Field) => {
    const has = addressesIn(one.value).length > 0 || (!one.value && addressesIn(one.placeholder).length > 0);
    if (has !== one.hasAttribute(ATTR)) one.toggleAttribute(ATTR, has);
};
const fields = (root: ParentNode) => root.querySelectorAll<Field>('input, textarea').forEach(field);

const canvases: (() => void)[] = [];

function look(node: Node): void {
    if (node instanceof Text) return read(node);
    if (!(node instanceof Element)) return;
    const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) read(walker.currentNode as Text);
    if (node.matches('input, textarea')) field(node as Field);
    else fields(node);
    for (const one of node.matches('canvas') ? [node] : node.querySelectorAll('.roost-console canvas')) if (one.closest('.roost-console')) canvases.push(veilCanvas(one as HTMLCanvasElement));
}
/** Texts that left the page. */
const tidy = () => {
    for (const [text, own] of ranges)
        if (!text.isConnected) {
            own.forEach((one) => marks!.delete(one));
            ranges.delete(text);
        }
};

/** The small text of the browser that shows when the pointer rests on something. */
const over = (event: Event) => {
    const at = event.target instanceof Element ? event.target.closest('[title]') : null;
    if (at && addressesIn(at.getAttribute('title')!).length) at.removeAttribute('title');
};
const typed = (event: Event) => (event.target instanceof HTMLInputElement || event.target instanceof HTMLTextAreaElement) && field(event.target);

const watcher = new MutationObserver((changes) => {
    for (const { type, target, addedNodes } of changes) {
        if (type === 'characterData') read(target as Text);
        else for (const node of addedNodes) if (node.isConnected) look(node);
    }
});
let timer = 0;
let deaf: (() => void) | null = null;

export function start(): void {
    if (timer) return;
    if (marks) CSS.highlights.set(NAME, marks);
    // What the panel was told is known before the page shows it, so a name is blurred from its first moment.
    const answers = queryClient.getQueryCache();
    for (const one of answers.getAll()) learnFrom(one.state.data);
    deaf = answers.subscribe((event) => {
        if (event.type === 'updated' && event.action.type === 'success' && learnFrom(event.query.state.data)) look(document.body);
    });
    look(document.body);
    watcher.observe(document.body, { subtree: true, childList: true, characterData: true });
    document.addEventListener('pointerover', over, true);
    document.addEventListener('input', typed, true);
    // What the page itself writes into a field tells nobody.
    timer = window.setInterval(() => {
        fields(document);
        if (marks) tidy();
    }, 1000);
}
/** Names that are addresses without a port beside them too, such as those of the open server. */
export function know(names: readonly (string | null | undefined)[]): void {
    if (names.map(learn).some(Boolean) && timer) look(document.body);
}
export function stop(): void {
    clearInterval(timer);
    timer = 0;
    deaf?.();
    watcher.disconnect();
    document.removeEventListener('pointerover', over, true);
    document.removeEventListener('input', typed, true);
    canvases.splice(0).forEach((end) => end());
    marks?.clear();
    ranges.clear();
    if (marks) CSS.highlights.delete(NAME);
    document.querySelectorAll(`[${ATTR}]`).forEach((one) => one.removeAttribute(ATTR));
}
