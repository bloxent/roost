// What the shop needs in the browser: the panel's landscapes, light and dark, and the choice of a game on the start page.
import './shop.css';
import { H, world, type Ink, type Scene } from '../../src/world/draw';
import { anyOf, guess } from '../../src/world/pick';
import { readWords, showWords } from '../../src/said';

const color = (ink: Ink) => (typeof ink === 'number' ? `color-mix(in oklab, var(--near) ${ink}%, var(--sky))` : `var(--${ink})`);
/** <roost-world words="Valheim server" seed="7" width="560">: the landscape the panel draws for the same words. */
class RoostWorld extends HTMLElement {
    static observedAttributes = ['data-done'];

    // When a part of the page is answered anew, the empty element of the server takes the place of the drawn one. It is drawn again before anybody sees it.
    attributeChangedCallback(_: string, was: string | null, is: string | null) {
        if (was !== null && is === null) requestAnimationFrame(() => this.isConnected && this.connectedCallback());
    }

    connectedCallback() {
        const { scene, words = '', seed = words, width = '560', mood = 'day' } = this.dataset;
        const wide = Number(width);
        const which = (scene || guess([words]) || anyOf(seed)) as Scene;
        if (this.dataset.done === which + seed) return;
        this.dataset.done = which + seed;
        const paths = world(which, seed, wide).map(({ d, ink, see, line, move }) => {
            const paint = line ? `fill:none;stroke:${color(ink)}` : `fill:${color(ink)}`;
            return `<path d="${d}" style="${paint}"${move ? ` data-move="${move}"` : ''}${see === undefined ? '' : ` opacity="${see}"`}${line === undefined ? '' : ` stroke-width="${line}"`}/>`;
        });
        this.innerHTML = `<svg class="roost-world" data-scene="${which}" data-mood="${mood}" style="--wide:${wide}" viewBox="0 0 ${wide} ${H}" preserveAspectRatio="xMidYMax slice" aria-hidden="true">${paths.join('')}</svg>`;
    }
}
customElements.define('roost-world', RoostWorld);

/** Light, dark, or as the computer says. The first paint is done by a line in the head of the page. */
const paint = () => {
    const kept = (localStorage.getItem('theme_mode') ?? '').replaceAll('"', '') || document.documentElement.dataset.first || 'dark';
    const dark = kept === 'dark' || (kept !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.classList.toggle('light', !dark);
    // The bar of a phone takes the colour of the page.
    const bar = document.querySelector<HTMLMetaElement>('meta[name=theme-color][data-dark]');
    if (bar) bar.content = (dark ? bar.dataset.dark : bar.dataset.light) ?? bar.content;
};
matchMedia('(prefers-color-scheme: dark)').addEventListener('change', paint);
document.addEventListener('livewire:navigated', paint);
document.addEventListener('click', (event) => {
    const at = event.target as Element;
    if (at.closest('[data-roost-scheme]')) {
        localStorage.setItem('theme_mode', JSON.stringify(document.documentElement.classList.contains('dark') ? 'light' : 'dark'));
        paint();
    }
});

/** Somebody's own picture: cut to a square in the middle and made small here, so that a large photo is never sent and nothing else in the file is. */
const SIDE = 256;
const square = async (file: File) => {
    const picture = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const side = Math.min(picture.width, picture.height), paper = Object.assign(document.createElement('canvas'), { width: SIDE, height: SIDE });
    const pen = paper.getContext('2d')!;
    pen.imageSmoothingQuality = 'high';
    pen.drawImage(picture, (picture.width - side) / 2, (picture.height - side) / 2, side, side, 0, 0, SIDE, SIDE);
    picture.close();
    return paper.toDataURL('image/png');
};
const face = async (box: HTMLElement, file: File | null) => {
    const say = box.querySelector<HTMLElement>('[data-say]')!, off = box.querySelector<HTMLElement>('[data-off]')!;
    say.hidden = true;
    box.setAttribute('aria-busy', 'true');
    try {
        const token = document.querySelector<HTMLMetaElement>('meta[name=csrf-token]')!.content;
        const answer = await fetch(box.dataset.to!, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ picture: file && (await square(file)) }) });
        if (!answer.ok) throw new Error(String(answer.status));
        const { face: src, own: has } = (await answer.json()) as { face: string; own: boolean };
        document.querySelectorAll<HTMLImageElement>('img[data-roost-face]').forEach((one) => (one.src = src));
        off.hidden = !has;
    } catch {
        say.textContent = box.dataset.bad ?? '';
        say.hidden = false;
    }
    box.removeAttribute('aria-busy');
};
document.addEventListener('change', ({ target }) => {
    const field = target as HTMLInputElement, box = field.closest<HTMLElement>('[data-roost-own-face]');
    if (!box || field.type !== 'file' || !field.files?.[0]) return;
    void face(box, field.files[0]).finally(() => (field.value = ''));
});
document.addEventListener('click', ({ target }) => {
    const box = (target as Element).closest('[data-off]')?.closest<HTMLElement>('[data-roost-own-face]');
    if (box) void face(box, null);
});

/** "On the home screen" stands in the menu of a person while the browser can do it. */
type Offer = Event & { prompt: () => Promise<{ outcome: string }> };
let offer: Offer | null = null;
const install = () => document.querySelectorAll<HTMLElement>('[data-roost-install]').forEach((one) => (one.hidden = !offer));
addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    offer = event as Offer;
    install();
});
addEventListener('appinstalled', () => {
    offer = null;
    install();
});
document.addEventListener('livewire:navigated', install);
document.addEventListener('click', ({ target }) => {
    if (!offer || !(target as Element).closest('[data-roost-install]')) return;
    const now = offer;
    offer = null;
    void now.prompt().finally(install);
});

/** The name somebody wrote on the start page (Address) goes into the field of the order that asks for one, while that is still empty. */
const named = () => {
    const name = sessionStorage.getItem('roost-name');
    const field = name && document.querySelector<HTMLInputElement>('main input[type=text]:is([name*=domain i], [name*=hostname i])');
    if (!field || field.value) return;
    field.value = name;
    field.dispatchEvent(new Event('input', { bubbles: true }));
};
document.addEventListener('livewire:navigated', () => setTimeout(named, 60));

/** The owner's own words, blocks as high as what is in them, and clocks. */
const watch = new ResizeObserver((all) => all.forEach(({ target }) => {
    const cell = target.closest<HTMLElement>('.roost-cell');
    if (!cell) return;
    const [height, rem] = [(target as HTMLElement).offsetHeight, Number.parseFloat(getComputedStyle(document.documentElement).fontSize) || 16];
    cell.toggleAttribute('data-empty', height === 0);
    cell.style.setProperty('--h', String(Math.ceil(height / rem + 1)));
}));
const clocks = () => document.querySelectorAll<HTMLElement>('[data-clock]').forEach((one) => {
    const zone = one.closest<HTMLElement>('[data-zone]')?.dataset.zone;
    const how: Intl.DateTimeFormatOptions = one.dataset.clock === 'time' ? { hour: '2-digit', minute: '2-digit' } : { weekday: 'long', day: 'numeric', month: 'long' };
    one.textContent = new Intl.DateTimeFormat(`${document.documentElement.lang || 'en'}-u-nu-latn`, { ...how, ...(zone ? { timeZone: zone } : {}) }).format(new Date());
});
setInterval(clocks, 10_000);
const inLoupe = window.parent !== window && window.name.startsWith('roost-preview');
let loaded = false;
const own = () => {
    const page = document.getElementById('roost-words');
    if (page?.dataset.page) document.documentElement.dataset.roostPage = page.dataset.page;
    if (inLoupe) {
        const { src, css } = document.getElementById('roost-loupe')?.dataset ?? {};
        if (loaded || !src || !css) return;
        loaded = true;
        document.head.append(Object.assign(document.createElement('link'), { rel: 'stylesheet', href: css }));
        void import(/* @vite-ignore */ src);
        return;
    }
    showWords(readWords(JSON.parse(page?.textContent || '[]')));
    watch.disconnect();
    document.querySelectorAll('.roost-cell[data-auto] > .flow-root').forEach((one) => watch.observe(one));
    clocks();
};
own();
document.addEventListener('livewire:navigated', own);

/** The menu above stays one line: the last entries that find no room go under "More", in the order the owner gave them. */
const fits = () => document.querySelectorAll<HTMLElement>('.roost-fits').forEach((nav) => {
    const others = nav.querySelector<HTMLElement>(':scope > .roost-surplus'), list = others?.querySelector('.roost-surplus-list');
    if (!others || !list || !nav.clientWidth) return;
    const all = [...nav.children].filter((one): one is HTMLElement => one !== others) ;
    for (const one of all) one.style.removeProperty('display');
    others.hidden = true;
    const shown = all.filter((one) => getComputedStyle(one).display !== 'none').sort((a, b) => Number(getComputedStyle(a).order) - Number(getComputedStyle(b).order));
    const gone: HTMLElement[] = [];
    while (nav.scrollWidth > nav.clientWidth + 1 && shown.length > 1) {
        others.hidden = false;
        const last = shown.pop()!;
        last.style.setProperty('display', 'none', 'important');
        gone.unshift(last);
    }
    const links = gone.flatMap((one) => (one.matches('a') ? [one] : [...one.querySelectorAll('a')])) as HTMLAnchorElement[];
    list.replaceChildren(...links.map((from) => {
        const to = Object.assign(document.createElement('a'), { href: from.href, className: 'roost-choice', textContent: from.textContent!.trim() });
        if (from.hasAttribute('wire:navigate')) to.setAttribute('wire:navigate', '');
        if (from.getAttribute('aria-current')) to.setAttribute('aria-current', 'page');
        return to;
    }));
});
const wide = new ResizeObserver(() => fits());
const measure = () => {
    wide.disconnect();
    document.querySelectorAll('.roost-fits').forEach((nav) => wide.observe(nav));
    fits();
    void document.fonts.ready.then(fits);
};
measure();
document.addEventListener('livewire:navigated', measure);
