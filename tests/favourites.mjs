// What a person made with an older Roost is still there after the update: favourites, own folders, alerts put away.
// node favourites.mjs <url> <server> <file>: writes the file when it is not there, compares with it when it is. PANEL_PASSWORD is the test account's.
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { browser, wait } from './chrome.mjs';

const [base, server, file] = process.argv.slice(2), old = existsSync(file) ? JSON.parse(readFileSync(file, 'utf8')) : null;
const page = await browser(), { send, run } = page;
await send('Emulation.setDeviceMetricsOverride', { width: 1366, height: 900, deviceScaleFactor: 1, mobile: false });
await page.signIn(base);
const folders = '/api/client/extensions/roost/folders';
if (old) await run(`Object.entries(${JSON.stringify(old.storage)}).forEach(([key, value]) => localStorage.setItem(key, value))`);
await page.go(`${base}/server/${server}`), await wait(900);
const starred = () => run(`[...document.querySelectorAll('.roost-folds [role=group].contents [data-key]')].map((one) => one.dataset.key)`);
if (!old) {
    for (const entry of ['databases', 'files']) {
        await run(`document.querySelector('[data-group=files]')?.getAttribute('aria-expanded') === 'true' || document.querySelector('[data-group=files]')?.click()`), await wait(300);
        await run(`(() => { const one = document.querySelector('[data-key="server:${entry}"]'), box = one.getBoundingClientRect(); one.dispatchEvent(new MouseEvent('contextmenu', { bubbles: true, cancelable: true, button: 2, clientX: box.x + 9, clientY: box.y + 9 })); })()`), await wait(600);
        await run(`document.querySelector('[role=menuitem]').click()`), await wait(500);
    }
    await run(`fetch('/api/client').then((r) => r.json()).then(({ data }) => fetch('${folders}', { method: 'PUT', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)[1]) }, body: JSON.stringify({ folders: [{ id: 'mine1', name: 'My evening', icon: 'moon', servers: data.slice(0, 2).map((one) => one.attributes.uuid) }] }) })).then((r) => r.status)`);
}
const state = { starred: await starred(), folders: await run(`fetch('${folders}').then((r) => r.json())`) };
await page.go(`${base}/`), await wait(900);
state.list = await run(`document.querySelector('main').innerText.includes('My evening')`);
if (old) {
    const same = ['starred', 'folders', 'list'].filter((key) => JSON.stringify(old[key]) === JSON.stringify(state[key]));
    console.log(`${same.length} of 3 the same${same.length === 3 ? '' : `: ${JSON.stringify(old)} / ${JSON.stringify(state)}`}`);
    await page.close(same.length === 3 ? 0 : 1);
}
state.storage = await run(`Object.fromEntries(Object.entries(localStorage))`);
writeFileSync(file, JSON.stringify(state));
console.log('kept', JSON.stringify(state).slice(0, 700));
await page.close(0);
