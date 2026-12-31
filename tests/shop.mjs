// Shop and panel wear one design, by hand: a colour changed in Loupe shows in the shop, a design chosen in the shop shows in the panel, and Loupe names the shop.
// node tests/shop.mjs <panel url> <shop url> <settings.json> <out folder>. Both must be joined. PANEL_PASSWORD is the one of the test owner on both sides, SHOP_USER their address in the shop.
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { browser, wait } from './chrome.mjs';
const [panel, shop, list, out] = process.argv.slice(2), settings = JSON.parse(readFileSync(list, 'utf8')); mkdirSync(out, { recursive: true });
let wrong = 0; const is = (name, right, more = '') => { if (!right) wrong++; console.log(right ? 'ok' : 'WRONG', name, right ? '' : more); };
const until = async (page, js, what, times = 50) => { for (let i = 0; i < times; i++) { if (await page.run(js).catch(() => false)) return true; await wait(400); } throw new Error(`Never: ${what}`); };
const go = async (page, url) => { await page.send('Page.navigate', { url }); await wait(1800); };
const [a, b] = await Promise.all([browser(), browser()]);
try {
    for (const one of [a, b]) await one.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
    await Promise.all([a.signIn(panel, 'admin'), (async () => {
        await go(b, `${shop}/login`);
        for (const [css, text] of [['input[type=email]', process.env.SHOP_USER ?? 'admin@example.test'], ['input[type=password]', process.env.PANEL_PASSWORD]]) { await b.run(`document.querySelector('${css}').focus()`); await b.send('Input.insertText', { text }); }
        await b.run(`document.querySelector('input[type=password]').closest('form').requestSubmit()`); await until(b, `location.pathname !== '/login'`, 'signed in to the shop');
    })()]);
    // Loupe
    const label = `${settings.darkPrimary.label}, as text`, field = `document.querySelector('input[aria-label=${JSON.stringify(label)}]')`;
    await go(a, `${panel}/panel/roost`); await until(a, `!!document.querySelector('.roost-studio-nav')`, 'Loupe'); await wait(1500);
    const section = async (name) => { await a.run(`[...document.querySelectorAll('.roost-studio-nav button')].find((one) => one.innerText.trim() === '${name}').click()`); await wait(900); };
    await section('Shop'); is('Loupe names the shop', await a.run(`document.querySelector('.roost-studio').innerText.includes(${JSON.stringify(new URL(shop).host)})`)); writeFileSync(`${out}/loupe-shop.png`, await a.shot());
    await section('Colours'); await until(a, `!!${field}`, 'the colour');
    const want = (await a.run(`${field}.value`)).toLowerCase() === '#12ab9c' ? '#12ab9d' : '#12ab9c';
    await a.run(`(() => { const e = ${field}; Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set.call(e, '${want}'); e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new FocusEvent('focusout', { bubbles: true })); })()`); await wait(700);
    await a.run(`[...document.querySelectorAll('.roost-studio button')].find((one) => one.innerText.trim() === 'Save for everybody').click()`); await until(a, `document.body.innerText.includes('Everything is saved.')`, 'saved');
    const css = async (page, url) => { await go(page, url); return page.run(`document.getElementById('theme-settings')?.textContent ?? ''`); };
    await wait(1500); const got = await css(b, shop + '/'); is('a colour saved in Loupe is in the shop', got.includes(want)); is('both write the same colours', got.trim() === (await css(a, panel + '/')).trim());
    // the shop's page of designs
    await go(b, `${shop}/roost/designs`); writeFileSync(`${out}/shop-designs.png`, await b.shot());
    for (const id of ['parade', 'premiere']) {
        await go(b, `${shop}/roost/designs`); await b.run(`document.querySelector('input[name=design][value=${id}]').closest('form').querySelector('button[type=submit]').click()`); await wait(2500);
        is(`${id} chosen in the shop: the shop says so`, await b.run(`!!document.querySelector('[role=status]') && document.documentElement.dataset.roostStyle === '${id}'`), await b.run(`document.querySelector('[role=status]')?.innerText`));
        await go(a, panel + '/'); is(`${id}: the panel wears it`, await a.run(`document.documentElement.dataset.roostStyle === '${id}'`));
    }
    is('the colour of before is gone on both sides', !(await css(b, shop + '/')).includes(want) && !(await css(a, panel + '/')).includes(want));
    is('no page errors', !a.errors.length && !b.errors.length, [...a.errors, ...b.errors].slice(0, 3).join(' | '));
} catch (cause) { wrong++; console.log('WRONG', cause.message); writeFileSync(`${out}/stopped.png`, await a.shot()); }
console.log(`${wrong} wrong`); await Promise.all([a.leave(), b.leave()]); process.exit(wrong ? 1 : 0);
