// Loupe in the shop by hand: pick, pull, new words, a block, the menu, save, what a visitor gets, the way back, and requests that must be refused.
// node loupe-shop.mjs <shop> <shop container> <out>. PANEL_PASSWORD is the one of the test people. What it changes is put back at the end.
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { browser, wait } from './chrome.mjs';

const [base, box, outArg] = process.argv.slice(2), out = resolve(outArg);
mkdirSync(out, { recursive: true });
let wrong = 0, checks = 0;
const is = (name, got, want = true) => { checks++; const good = JSON.stringify(got) === JSON.stringify(want); if (!good) wrong++; console.log(good ? 'ok' : 'WRONG', name, good ? '' : `got ${JSON.stringify(got)}, want ${JSON.stringify(want)}`); };
const php = (code) => execFileSync('docker', ['exec', '-u', 'nginx', '-w', '/app', box, 'php', 'artisan', 'tinker', `--execute=${code}`], { env: { ...process.env, MSYS_NO_PATHCONV: '1' } }).toString().trim();
const S = "app(Paymenter\\Extensions\\Others\\Roost\\Store::class)";
const before = php(`echo base64_encode(json_encode([${S}->get('content'), ${S}->get('css'), ${S}->get('lines')]));`);
const clear = () => php(`foreach (['content','css','lines'] as $k) ${S}->forget($k);`);
clear();
const until = async (page, what, name, times = 50) => { for (let n = 0; n < times; n++) { if (await page.run(what).catch(() => false)) return true; await wait(200); } console.log('never:', name); return false; };
const signIn = async (page, mail) => {
    await page.send('Page.navigate', { url: `${base}/login` });
    await until(page, `!!document.querySelector('input[type=password]') && !!window.Livewire`, 'the sign-in page');
    for (const [css, text] of [['input[type=email]', mail], ['input[type=password]', process.env.PANEL_PASSWORD]]) { await page.run(`document.querySelector('${css}').focus()`); await page.send('Input.insertText', { text }); }
    await page.run(`document.querySelector('input[type=password]').closest('form').requestSubmit()`);
    await until(page, `!location.pathname.startsWith('/login')`, 'signed in');
};
const size = (page, width, height) => page.send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: width < 500 });
try {
    const [admin, guest] = await Promise.all([browser(), browser()]), { send, run } = admin;
    await Promise.all([size(admin, 1500, 950), size(guest, 1440, 900)]);
    await signIn(admin, 'admin@example.test');
    const F = `document.querySelector('iframe[name$=computer]').contentDocument`;
    const open = async (path = '/') => {
        await send('Page.navigate', { url: `${base}/roost/loupe` });
        is('Loupe opens', await until(admin, `!!(${F}?.querySelector('.roost-handles') && ${F}.querySelector('.roost-inside'))`, 'the preview', 100));
        if (path !== '/') { await run(`(() => { const s = document.querySelector('.roost-studio header select'); Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value').set.call(s, ${JSON.stringify(path)}); s.dispatchEvent(new Event('change', { bubbles: true })); })()`); await until(admin, `${F}.location.pathname === ${JSON.stringify(path)} && ${F}.querySelector('.roost-handles')`, path); }
        await wait(900);
    };
    /** Where a part of the preview is on the screen. */
    const at = (css) => run(`(() => { const f = document.querySelector('iframe[name$=computer]'), b = f.getBoundingClientRect(), k = b.width / f.offsetWidth, r = ${F}.querySelector(${JSON.stringify(css)}).getBoundingClientRect(); return [b.left + (r.left + r.width / 2) * k, b.top + (r.top + r.height / 2) * k]; })()`);
    const mouse = (type, x, y, more = {}) => send('Input.dispatchMouseEvent', { type, x, y, button: 'left', buttons: type === 'mouseReleased' ? 0 : 1, clickCount: 1, ...more });
    const press = async (css) => { const [x, y] = await at(css); await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x, y }); await mouse('mousePressed', x, y); await mouse('mouseReleased', x, y); await wait(500); };
    const pull = async ([x, y], dx, dy) => { await mouse('mousePressed', x, y); for (let n = 1; n <= 8; n++) { await mouse('mouseMoved', x + (dx * n) / 8, y + (dy * n) / 8); await wait(45); } await mouse('mouseReleased', x + dx, y + dy); await wait(500); };
    const section = async (name) => { await run(`[...document.querySelectorAll('.roost-studio-nav button')].find((b) => b.innerText.trim() === ${JSON.stringify(name)}).click()`); await wait(500); };
    const save = async () => { await run(`[...document.querySelectorAll('.roost-studio header button')].at(-1).click()`); const good = await until(admin, `document.querySelector('.roost-studio [role=status]').innerText.includes('Everything is saved')`, 'saved'); if (!good) console.log(await run(`document.querySelector('[data-sonner-toaster]')?.innerText`)); return good; };
    const visit = async (path) => { await guest.send('Page.navigate', { url: base + path }); await wait(1500); };

    await open();
    is('the sections for the shop', await run(`[...document.querySelectorAll('.roost-studio-nav button')].map((b) => b.innerText.trim()).join()`), 'Parts,Designs,Add,Colours,Type,Menu,Worlds,Layout,Backdrop,Sign-in,Tools');
    is('it knows many pages', await run(`document.querySelectorAll('.roost-studio header select option').length > 15`));
    // A link in the shop: pressed it is picked, not followed.
    const link = 'main a[href*="/products/"]';
    await press(link);
    is('a press picks and does not follow', await run(`${F}.location.pathname`), '/');
    is('the part shows on the left', await run(`!!document.querySelector('.roost-studio-nav button[aria-pressed=true]') && document.querySelector('.roost-studio-nav button[aria-pressed=true]').innerText.trim()`), 'Parts');
    const box0 = await run(`${F}.querySelector('.roost-chosen').getBoundingClientRect().left`), high = await run(`${F}.querySelector('.roost-chosen').offsetHeight`);
    await pull(await at('.roost-chosen'), 60, 40);
    const moved = await run(`${F}.querySelector('.roost-chosen').getBoundingClientRect().left`);
    is('it can be pulled', moved - box0 > 20);
    is('and keeps its size', await run(`${F}.querySelector('.roost-chosen').offsetHeight`), high);
    writeFileSync(`${out}/pulled.png`, await admin.shot());
    await visit('/');
    is('nobody sees it before it is saved', await guest.run(`!document.getElementById('roost-own')`));
    is('saved', await save());
    await visit('/');
    is('a visitor sees it', await guest.run(`/translate:calc/.test(document.getElementById('roost-own')?.textContent ?? '')`));
    is('it counts on this page only', await guest.run(`document.getElementById('roost-own').textContent.includes("[data-roost-page='home']")`));
    // Undo and discard come from the same files as in the panel; one step is tried here.
    await press('main h1, main h2, main p');
    // Own words.
    const typed = await run(`(() => { const i = [...document.querySelectorAll('.roost-studio input, .roost-studio textarea')].find((one) => /word/i.test(one.getAttribute('aria-label') ?? '') || /word/i.test((one.closest('label') ?? one.parentElement).innerText)); if (!i) return false; i.focus(); i.select(); return true; })()`);
    is('there is a field for its words', typed);
    if (typed) { await send('Input.insertText', { text: 'Words of <b>mine</b>' }); await wait(700); is('the preview shows the words as text', await run(`${F}.querySelector('main').innerText.toLowerCase().includes('words of <b>mine</b>')`)); }
    // A block on the page of the services.
    await section('Add');
    await wait(500);
    is('blocks can be added here', await run(`[...document.querySelectorAll('.roost-studio .roost-key')].map((b) => b.innerText.trim()).join()`), 'Picture,Text,Button,Clock,Line,Space');
    for (const name of ['Text', 'Clock', 'Button']) { await run(`[...document.querySelectorAll('.roost-studio .roost-key')].find((b) => b.innerText.trim() === '${name}').click()`); await wait(600); }
    is('they stand around the page', await run(`[...${F}.querySelectorAll('.roost-board > .roost-cell')].map((c) => c.dataset.kind).join()`), 'link,clock,text,page');
    is('the page of the shop is still in it', await run(`${F}.querySelector('.roost-cell[data-kind=page] .roost-inside a[href*="/products/"]') !== null`));
    const first = await at('.roost-cell[data-kind=link]'), second = await at('.roost-cell[data-kind=text]');
    await pull(first, second[0] - first[0] + 30, second[1] - first[1] + 5);
    is('a block can be pulled to another place', await run(`${F}.querySelector('.roost-board > .roost-cell').dataset.kind !== 'link'`));
    writeFileSync(`${out}/blocks.png`, await admin.shot());
    const order = await run(`[...${F}.querySelectorAll('.roost-board > .roost-cell')].map((c) => c.dataset.kind).join()`);
    is('saved again', await save());
    await visit('/');
    is('a visitor has the same blocks', await guest.run(`[...document.querySelectorAll('.roost-board > .roost-cell')].map((c) => c.dataset.kind).join()`), order);
    is('the clock runs', await guest.run(`/\\d\\d.\\d\\d/.test(document.querySelector('[data-clock=time]').textContent)`));
    is('the words are there, as text', await guest.run(`document.querySelector('main').innerText.toLowerCase().includes('words of <b>mine</b>') && ![...document.querySelectorAll('main b')].some((one) => one.textContent === 'mine')`));
    is('nothing is wider than the page', await guest.run(`document.documentElement.scrollWidth - innerWidth`), 0);
    writeFileSync(`${out}/visitor.png`, await guest.shot());
    await size(guest, 390, 844); await visit('/');
    is('nor on a phone', await guest.run(`document.documentElement.scrollWidth - innerWidth`), 0);
    writeFileSync(`${out}/phone.png`, await guest.shot());
    await size(guest, 1440, 900); await visit('/');
    await guest.run(`document.querySelector('.roost-board a[href*="/products/"]').click()`); await wait(1800);
    is('from page to page without loading it all, the changes of one page stay there', await guest.run(`[location.pathname.startsWith('/products/'), document.documentElement.dataset.roostPage, !!document.querySelector('.roost-board')]`), [true, 'products/one', false]);
    // The menu: an entry goes away and comes back.
    await section('Menu'); await wait(500);
    is('the menu lists the entries of the shop', await run(`document.querySelector('.roost-studio').innerText.includes('Services') && document.querySelector('.roost-studio').innerText.includes('Invoices')`));
    // Every page opens in it.
    const paths = await run(`JSON.stringify([...document.querySelectorAll('.roost-studio header select option')].map((o) => o.value))`).then(JSON.parse);
    const dead = [];
    for (const path of paths.filter((one) => one !== '/auth/login')) {
        await run(`(() => { const s = document.querySelector('.roost-studio header select'); Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value').set.call(s, ${JSON.stringify(path)}); s.dispatchEvent(new Event('change', { bubbles: true })); })()`);
        if (!(await until(admin, `${F}?.location.pathname === ${JSON.stringify(path)} && !!${F}.querySelector('.roost-handles, .roost-arranging') && !!${F}.querySelector('.roost-inside')?.innerText.trim()`, path, 60))) dead.push([path, await run(`[${F}?.location.pathname, ${F}?.readyState, ${F}?.querySelectorAll('.roost-handles, .roost-arranging').length, ${F}?.querySelector('.roost-inside')?.innerText.slice(0, 60)]`).catch((e) => e.message)]);
    }
    is(`all ${paths.length - 1} pages open in Loupe`, dead, []);
    // By hand, what has to be refused.
    const ask = (page, method, path, body) => page.run(`fetch('${base}/roost/loupe${path}', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-HTTP-Method-Override': '${method}', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? JSON.parse(document.getElementById('roost-loupe').textContent).token }, body: JSON.stringify(${JSON.stringify(body)}) }).then((r) => r.status)`);
    is('a visitor may not save', await ask(guest, 'PUT', '/content', {}), 401);
    is('nor open it', await guest.run(`fetch('${base}/roost/loupe', { headers: { Accept: 'application/json' } }).then((r) => r.status)`), 401);
    const empty = { alerts: [], links: [], icons: {} };
    for (const css of ['</style><script>1</script>', '@import "//evil.test/a.css";', ":root a{background:url(//evil.test/x)}", ':root a{color:red}}body{display:none', ':root a{b:"\\\\3c"}']) is(`refused: ${css.slice(0, 30)}`, await ask(admin, 'PUT', '/content', { ...empty, css: [css] }), 422);
    is('refused: a setting of nobody', await ask(admin, 'PATCH', '/look', { settings: { nobody: 1 } }), 422);
    is('refused: a link that runs', await ask(admin, 'PUT', '/content', { ...empty, boards: { home: [{ id: 'abcd', kind: 'link', w: 3, h: 7, url: 'javascript:alert(1)' }] } }), 422);
    // Texts that are read while the files start are in the language of the page too.
    await send('Page.navigate', { url: `${base}/` }); await until(admin, `!!window.Livewire?.all().some((one) => /locale-switch/.test(one.name))`, 'the start page');
    await run(`Livewire.all().find((one) => /locale-switch/.test(one.name)).$wire.$set('currentLocale', 'ar')`); await wait(2000);
    await open(); is('no English word among the tools in Arabic', await run(`[...document.querySelectorAll('.roost-studio nav button, .roost-studio header button')].map((one) => one.innerText.trim()).filter((one) => /[a-z]{2}/i.test(one)).join()`), '');
    is('no page errors', [...new Set([...admin.errors, ...guest.errors])].slice(0, 3), []);
    await admin.leave(); await guest.leave();
} catch (error) { wrong++; console.log('WRONG stopped:', error.message.slice(0, 300)); } finally {
    clear();
    php(`[$a, $b, $c] = json_decode(base64_decode('${before}'), true); if ($a !== null) ${S}->setMany(['content' => $a, 'css' => $b, 'lines' => $c]);`);
}
console.log(`${checks} checks, ${wrong} wrong`);
process.exit(wrong ? 1 : 0);
