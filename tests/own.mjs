// What people arrange for themselves, in a real browser: order with the mouse, the keys and a finger, the bar, windows, the blur, the menu.
// node tests/own.mjs <url>: for a test panel with the servers of tests/own-seed.php and "Bar of servers" switched on. PANEL_PASSWORD is the test account's.
import { browser, wait } from './chrome.mjs';

const [base] = process.argv.slice(2);
const page = await browser();
const { send, run } = page;
let good = 0, bad = 0;
const say = (what, ok, more = '') => (ok ? good++ : bad++, console.log(`${ok ? 'ok  ' : 'FAIL'} ${what}${more === '' ? '' : ` (${more})`}`));
const size = (width, height, mobile = false) => send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile });
page.on('Runtime.consoleAPICalled', ({ type, args }) => { const said = args.map((one) => one.description ?? one.value).join(' '); if (type === 'error' && /extensions\]|not a function|Minified/.test(said)) page.errors.push(said.slice(0, 200)); });
await size(1366, 900);
await page.signIn(base);
const call = (method, url, body) => run(`fetch('${url}', { method: '${method}', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)[1]) }, body: ${body === undefined ? 'undefined' : JSON.stringify(JSON.stringify(body))} }).then((r) => r.status)`);
const press = (text, tag = 'button') => run(`(() => { const b = [...document.querySelectorAll(${JSON.stringify(tag)})].find((b) => (b.innerText.trim() || b.getAttribute('aria-label')) === ${JSON.stringify(text)} || b.getAttribute('aria-label') === ${JSON.stringify(text)}); b?.click(); return Boolean(b); })()`);
const key = async (k, modifiers = 0) => { await send('Input.dispatchKeyEvent', { type: 'keyDown', key: k, modifiers }); await send('Input.dispatchKeyEvent', { type: 'keyUp', key: k, modifiers }); await wait(120); };
const mouse = (type, x, y) => send('Input.dispatchMouseEvent', { type, x, y, button: 'left', buttons: type === 'mouseReleased' ? 0 : 1, clickCount: 1 });
const drag = async (from, to, during) => { await mouse('mousePressed', ...from); for (let i = 1; i <= 10; i++) { await mouse('mouseMoved', from[0] + (to[0] - from[0]) * i / 10, from[1] + (to[1] - from[1]) * i / 10); await wait(40); } await during?.(); await mouse('mouseReleased', ...to); await wait(500); };
const box = (s) => run(`(() => { const r = document.querySelector(${JSON.stringify(s)})?.getBoundingClientRect(); return r && { x: r.x, y: r.y, w: r.width, h: r.height }; })()`);
const own = '/api/client/extensions/roost';
const ids = await run(`fetch('/api/client?per_page=100').then((r) => r.json()).then((d) => Object.fromEntries(d.data.map((one) => [one.attributes.name, one.attributes])))`);
await call('DELETE', `${own}/order`), await call('PUT', `${own}/menu`, { order: [], other: [] }), await call('PUT', `${own}/pins`, { servers: [] }), await call('PUT', `${own}/blur`, { on: false });

const grips = () => run(`[...document.querySelectorAll('.roost-order [data-grip]')].map((one) => one.getAttribute('aria-label'))`);
const middle = (n) => run(`(() => { const r = document.querySelectorAll('.roost-order [data-grip]')[${n}].getBoundingClientRect(); return [r.x + r.width / 2, r.y + r.height / 2]; })()`);
// On a busy computer the list needs more than a moment until it can be moved.
const arrange = async () => { await page.go(`${base}/`); for (let n = 0; n < 60 && !(await grips()).length; n++) await press('Order'), await wait(500); await wait(1000); };
const shown = () => run(`[...document.querySelectorAll('.roost-tile > a')].map((one) => one.getAttribute('aria-label'))`);
await arrange();
const first = await grips();
await drag(await middle(0), await middle(2));
await wait(900);
let now = await grips();
say('the mouse moves a server', now[2] === first[0] && now[0] === first[1]);
await run(`document.querySelectorAll('.roost-order [data-grip]')[2].focus()`), await key('Home'), await wait(900);
say('the keys bring it back', (await grips()).join() === first.join());
await key('End'), await wait(200), await press('As it was');
for (let n = 0; n < 40 && (await grips()).join() !== first.join(); n++) await wait(250);
say('"As it was" shows the order of the panel at once', (await grips()).join() === first.join());
await run(`document.querySelectorAll('.roost-order [data-grip]')[0].focus()`), await key('End'), await press('Done'), await wait(900);
const kept = await shown();
await page.go(`${base}/`);
say('the order is there after a new load', (await shown()).join() === kept.join() && kept.at(-1) !== kept[0], kept.join(', '));
await call('DELETE', `${own}/order`);

const [one, two] = Object.values(ids);
for (const path of ['/files', '']) for (const { identifier } of [one, two]) await page.go(`${base}/server/${identifier}${identifier === one.identifier ? path || '/files' : ''}`);
for (let n = 0; n < 3; n++) {
    await press(one.name, '.roost-bar a'), await wait(2000);
    say('the bar opens the page one left', (await run('location.pathname')) === `/server/${one.identifier}/files` && !(await run(`document.body.innerText.includes('CancelledError')`)));
    await press(two.name, '.roost-bar a'), await wait(2000);
    say('and leads back', (await run('location.pathname')) === `/server/${two.identifier}` && !(await run(`document.body.innerText.includes('CancelledError')`)));
}

await press('Windows'), await wait(600);
await press('Activity', '[role^=menuitem]'), await wait(3500);
for (let n = 0; n < 40 && !(await run(`Boolean(document.querySelector('[data-window] iframe')?.contentDocument?.body?.innerText.trim())`)); n++) await wait(500); // a busy computer needs longer
say('a page in a window has nothing around it', await run(`(() => { const inner = document.querySelector('[data-window] iframe')?.contentDocument; return Boolean(inner?.body.innerText.trim()) && !inner.querySelector('.roost-side, .roost-bar, .roost-rail'); })()`));
const place = () => run(`(() => { const r = document.querySelector('[data-window]').getBoundingClientRect(); return [r.x, r.y, r.width, r.height]; })()`);
const [x, y] = await place();
await drag([x + 120, y + 16], [2, 400]);
say('at the edge it takes half the screen', Math.abs((await place())[2] - 671) < 12);
await run(`document.querySelectorAll('[data-window] button').forEach((one) => /put away|mini|dock/i.test(one.getAttribute('aria-label') + one.title) && one.click())`), await wait(600);
say('it waits in the dock', await run(`Boolean(document.querySelector('.roost-dock button'))`));
await run(`document.querySelector('.roost-dock button').click()`), await wait(500);

await key('x'), await wait(1500);
say('addresses are blurred, in the window too', await run(`document.documentElement.dataset.roostBlur === 'on' && CSS.highlights.get('roost-address').size > 0`));
await key('x'), await wait(500);
say('and shown again', await run(`!CSS.highlights.has('roost-address')`));

await call('PUT', `${own}/menu`, { order: [], other: ['activity'] });
await page.go(`${base}/server/${two.identifier}/activity`), await wait(800);
say('a page under Other is in the menu', await run(`document.querySelectorAll('#roost-menu a[href$="/activity"], [data-key$="activity"]').length > 0`));
await call('PUT', `${own}/menu`, { order: [], other: [] });

await size(390, 844, true), await send('Emulation.setTouchEmulationEnabled', { enabled: true });
await arrange();
const was = await grips(), [from, to] = [await middle(0), await middle(1)];
const touch = (type, at) => send('Input.dispatchTouchEvent', { type, touchPoints: at ? [{ x: at[0], y: at[1] }] : [] });
await touch('touchStart', from);
for (let n = 1; n <= 12; n++) await touch('touchMove', [0, 1].map((k) => from[k] + ((to[k] - from[k]) * n) / 12)), await wait(50);
await touch('touchEnd'), await wait(900);
now = await grips();
say('a finger moves a server', now[0] === was[1] && now[1] === was[0]);
say('nothing is wider than the phone', await run('document.documentElement.scrollWidth <= 390'));
await press('Done'), await wait(900), await call('DELETE', `${own}/order`);
say('no faults', page.errors.length === 0, page.errors.join('; '));
console.log(`${good} good, ${bad} bad`);
await page.close(bad ? 1 : 0);
