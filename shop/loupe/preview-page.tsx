// A page of the shop inside Loupe: shows the draft, and tells Loupe what somebody presses and pulls.
import './loupe.css';
import { createRoot, type Root } from 'react-dom/client';
import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { getContent, setContent, useContent, watchContent, LISTS } from '../../src/content';
import { files, lines } from '../../src/drawn';
import { ready } from '../../src/lang';
import { restoreDraft } from '../../src/look';
import { showWords } from '../../src/said';
import { showRules } from '../../src/rules';
import { loadLines } from './lines';
import { menuCss } from './menu';
import { given } from './panel';

setContent(given().content);
let entries: CSSStyleSheet | null = null;
const show = () => {
    showRules(getContent().rules);
    showWords(getContent().words);
    entries ??= new CSSStyleSheet();
    if (!document.adoptedStyleSheets.includes(entries)) document.adoptedStyleSheets = [...document.adoptedStyleSheets, entries];
    entries.replaceSync(menuCss(getContent()).join('\n'));
    void loadLines(getContent());
};
watchContent(show);
files.watch(show);
lines.watch(show);
// What the shop wrote for everybody makes way for the draft.
const plain = () => document.getElementById('roost-own')?.remove();

/** The page the shop wrote, in the middle of the blocks the owner puts around it. */
function Page({ node }: { node: Element }) {
    const box = useRef<HTMLDivElement>(null);
    useLayoutEffect(() => void (node.parentElement !== box.current && box.current!.append(node)), [node]);
    return <div ref={box} className='contents' />;
}
function Around({ node, PageBoard }: { node: Element; PageBoard: typeof import('../../src/board/Board').PageBoard }) {
    useContent();
    return <PageBoard><Page node={node} /></PageBoard>;
}
/** The entries of the menu as they stand on the page. */
const listed = (area: string) =>
    [...new Map([...document.querySelectorAll<HTMLElement>(`[data-key^='${area}:']`)].map((one) => [one.dataset.key!, { id: one.dataset.key!.slice(area.length + 1), label: one.textContent!.replace(/\s+/g, ' ').trim(), icon: one.dataset.icon || null }])).values()];
function Shown({ Preview }: { Preview: typeof import('../../src/designer/Preview').default }) {
    const [scheme, set] = useState<'dark' | 'light'>(document.documentElement.classList.contains('light') ? 'light' : 'dark');
    const setScheme = (next: 'dark' | 'light') => {
        document.documentElement.classList.toggle('dark', next === 'dark');
        document.documentElement.classList.toggle('light', next === 'light');
        set(next);
    };
    const [links] = useState(() => listed('main'));
    const [items] = useState(() => listed('account'));
    useEffect(plain, []);
    return <Preview model={{ scheme, setScheme, links, area: items.length ? { kind: 'account', nav: { items } } : { kind: 'dashboard' }, brand: { name: given().name, logo: given().logo } } as never} />;
}

let roots: Root[] = [];
let wrote: Element | null = null;
async function start() {
    const [{ default: Preview }, { PageBoard }] = await ready.then(() => Promise.all([import('../../src/designer/Preview'), import('../../src/board/Board')]));
    const main = document.querySelector('main');
    const node = main?.querySelector('.roost-inside');
    if (node && node === wrote) return;
    roots.forEach((root) => root.unmount());
    roots = [];
    wrote = node ?? null;
    plain();
    show();
    if (main && node) {
        const place = document.createElement('div');
        place.className = 'contents';
        main.append(place);
        place.append(node);
        main.querySelector(':scope > .roost-around')?.remove();
        roots.push(createRoot(Object.assign(place.appendChild(document.createElement('div')), { className: 'contents' })));
        roots[0].render(<Around node={node} PageBoard={PageBoard} />);
    }
    const over = document.body.appendChild(document.createElement('div'));
    const root = createRoot(over);
    root.render(<Shown Preview={Preview} />);
    roots.push(root);
}
restoreDraft();
try {
    const draft = sessionStorage.getItem(LISTS);
    if (draft) setContent(JSON.parse(draft));
} catch {
    // Without storage Loupe sends the draft a moment later.
}
void start();
document.addEventListener('livewire:navigated', () => void start());
