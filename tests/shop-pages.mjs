// The shop's own pages, by hand: order with choices, cart, ticket with a file, pay, another product, notices, security.
// node tests/shop-pages.mjs <shop url> <order path> <service id with an upgrade> <open bill> <out folder>. PANEL_PASSWORD is the one of the test owner. Only for a local test shop: it orders, writes tickets and leaves them.
import { mkdirSync, writeFileSync } from 'node:fs'; import { join, resolve } from 'node:path';
import { browser, wait } from './chrome.mjs';
const [shop, order, service, bill, out] = process.argv.slice(2); mkdirSync(out, { recursive: true });
let right = 0, wrong = 0; const is = (name, ok, more = '') => { ok ? right++ : wrong++; if (!ok) console.log('WRONG', name, more); };
const page = await browser(), { send, run } = page;
const until = async (js, what, times = 40) => { for (let i = 0; i < times; i++) { if (await run(js).catch(() => false)) return true; await wait(300); } writeFileSync(join(out, 'never.png'), await page.shot()); is(what, false, 'never came: ' + (await run('document.title + " " + location.pathname'))); return false; };
const go = async (path) => { await send('Page.navigate', { url: shop + path }); await wait(1500); await until(`document.readyState === 'complete' && !!window.Livewire`, `page ${path}`); await wait(300); };
const see = `[...document.querySelectorAll('main button, main a, [role=dialog] button, [role=dialog] a, [role=alertdialog] button')].filter((e) => e.offsetParent !== null || e.getClientRects().length)`;
const press = async (words) => { const ok = await run(`(() => { const e = ${see}.find((e) => e.innerText.trim() === ${JSON.stringify(words)} || e.getAttribute('aria-label') === ${JSON.stringify(words)}); if (!e) return false; e.click(); return true; })()`); is(`button ${words}`, ok); await wait(900); };
const type = async (css, text) => { await run(`(() => { const e = document.querySelector(${JSON.stringify(css)}); e.focus(); e.select?.(); })()`); await send('Input.insertText', { text }); await wait(500); };
const text = () => run(`document.querySelector('main').innerText.replace(/\\s+/g, ' ')`);
const sum = async (name) => run(`[...document.querySelectorAll('aside dl > div')].find((e) => e.innerText.toLowerCase().startsWith(${JSON.stringify(name)}))?.querySelector('dd').innerText`);
try {
    await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 900, deviceScaleFactor: 1, mobile: false });
    await go('/login'); await type('input[type=email]', 'admin@example.test'); await type('input[type=password]', process.env.PANEL_PASSWORD); await run(`document.querySelector('input[type=password]').closest('form').requestSubmit()`); await until(`location.pathname !== '/login'`, 'signed in');

    // Order
    await go(order); const first = await sum('total today'); is('a price', /\d/.test(first ?? ''), first);
    const pick = async (words) => { is(`choice ${words}`, await run(`(() => { const e = [...document.querySelectorAll('.roost-choose')].find((e) => e.innerText.includes(${JSON.stringify(words)})); if (!e) return false; e.click(); return true; })()`)); await wait(1500); };
    await pick('Helsinki'); const second = await sum('total today'); is('a place costs more', second !== first, `${first} ${second}`); is('it is marked', await run(`[...document.querySelectorAll('.roost-choose')].find((e) => e.innerText.includes('Helsinki')).querySelector('input').checked`));
    await run(`(() => { const e = document.querySelector('.roost-range'); e.value = 2; e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new Event('change', { bubbles: true })); })()`); await wait(1500); const third = await sum('total today'); is('more slots cost more', third !== second, `${second} ${third}`); is('it says 40', (await text()).includes('40 ·'));
    await run(`document.querySelector('main select').value = [...document.querySelector('main select').options].at(-1).value; document.querySelector('main select').dispatchEvent(new Event('change', { bubbles: true }))`); await wait(1500); const fourth = await sum('total today'); is('more memory costs more', fourth !== third, `${third} ${fourth}`);
    await run(`document.querySelector('main .roost-tick').click()`); await wait(1500); const fifth = await sum('total today'); is('a backup costs more', fifth !== fourth, `${fourth} ${fifth}`);
    await pick('Every three months'); is('another time, another price', (await sum('total today')) !== fifth); is('the setup is named', (await text()).toLowerCase().includes('then')); await pick('Every month'); is('and back', (await sum('total today')) === fifth, `${fifth} ${await sum('total today')}`); writeFileSync(join(out, 'order.png'), await page.shot());
    await press('Checkout'); await until(`!!document.querySelector('main [aria-invalid=true]')`, 'says what is missing in an order'); await type('main input[type=text]', 'Midgard');
    await press('Checkout'); await until(`location.pathname === '/cart'`, 'in the cart'); await wait(1200);

    // Cart
    const wares = () => run(`document.querySelectorAll('.roost-ware').length`), n = await wares(); is('it lies there', n > 0 && (await text()).includes('Helsinki')); const all = await sum('total'); await press('One more'); await wait(900); is('two of them', (await sum('total')) !== all && / each/.test(await text())); await press('One less'); await wait(900); is('one again', (await sum('total')) === all, `${all} ${await sum('total')}`);
    await run(`[...document.querySelectorAll('.roost-ware')].find((e) => e.innerText.includes('Helsinki')).querySelector('a').click()`); await until(`location.pathname.endsWith('/checkout')`, 'change it'); await wait(1200); is('the choices are kept', await run(`[...document.querySelectorAll('.roost-choose')].find((e) => e.innerText.includes('Helsinki')).querySelector('input').checked && document.querySelector('.roost-range').value === '2'`)); await go('/cart');
    if ((await text()).toLowerCase().includes('coupon') && await run(`!!document.querySelector('main input[name=coupon]')`)) { await type('main input[name=coupon]', 'NOBODY'); await press('Apply'); await wait(700); is('no such coupon', (await run('document.body.innerText')).toLowerCase().includes('not found')); }
    await run(`[...[...document.querySelectorAll('.roost-ware')].find((e) => e.innerText.includes('Helsinki')).querySelectorAll('button')].at(-1).click()`); await until(`document.querySelectorAll('.roost-ware').length === ${n - 1}`, 'out again');

    // Ticket
    await go('/tickets/create'); await press('Create'); await wait(700); is('says what is missing', await run(`document.querySelectorAll('main .text-destructive').length > 3`)); await type('main input[name=subject]', 'Test of the ticket page');
    for (const [name, at] of [['department', 1], ['priority', 2]]) await run(`(() => { const e = document.querySelector('main select[name=${name}]'); if (e) { e.selectedIndex = ${at}; e.dispatchEvent(new Event('change', { bubbles: true })); } })()`);
    await run(`document.querySelector('.CodeMirror').CodeMirror.setValue('It has **bold** words.')`); const file = resolve(out, 'note.txt'); writeFileSync(file, 'hello'); const { root } = await send('DOM.getDocument'); const { nodeId } = await send('DOM.querySelector', { nodeId: root.nodeId, selector: '#attachments' }); await send('DOM.setFileInputFiles', { nodeId, files: [file] }); await until(`document.querySelector('main').innerText.includes('note.txt')`, 'the file is named'); await wait(2500); writeFileSync(join(out, 'ticket.png'), await page.shot());
    await until(`[...document.querySelectorAll('main button[type=submit]')].some((e) => e.innerText.trim() === 'Create')`, 'the button after the upload');
    await press('Create'); if (await until(`/\\/tickets\\/\\d+$/.test(location.pathname)`, 'the ticket')) { await wait(1200);
        is('said', await run(`document.querySelector('.roost-said .prose strong')?.innerText === 'bold'`)); is('its file', (await text()).includes('note.txt')); await run(`document.querySelector('.CodeMirror').CodeMirror.setValue('And one more thing')`); await press('Reply'); await until(`document.querySelectorAll('.roost-said').length === 2`, 'answered'); is('the field is empty again', (await run(`document.querySelector('.CodeMirror').CodeMirror.getValue()`)) === '');
        await press('Close Ticket'); writeFileSync(join(out, 'close.png'), await page.shot()); await press('Confirm'); await until(`document.querySelector('aside .roost-sign').innerText.trim() === 'Closed'`, 'closed'); is('no button to close', !(await run(`${see}.some((e) => e.innerText.trim() === 'Close Ticket')`))); }

    // Pay
    await go(`/invoices/${bill}`); await press('Pay Now'); await until(`!!document.querySelector('[role=dialog] .roost-choose')`, 'ways to pay'); const pay = `[...document.querySelectorAll('[role=dialog] button')].find((e) => /pay|credit/i.test(e.innerText))`; is('nothing chosen, nothing to press', await run(`${pay}.disabled`));
    await run(`[...document.querySelectorAll('[role=dialog] .roost-choose')].at(-1).click()`); await wait(1200); is('chosen', await run(`!${pay}.disabled && [...document.querySelectorAll('[role=dialog] .roost-choose input')].at(-1).checked`)); await run(`${pay}.click()`); await wait(1800); is('the way opens', await run(`!document.querySelector('[role=dialog] .roost-choose') && document.querySelector('[role=dialog]').innerText.length > 60`)); writeFileSync(join(out, 'pay.png'), await page.shot());

    // Another product
    await go(`/services/${service}/upgrade`); await run(`[...document.querySelectorAll('.roost-choose')].at(-1).click()`); await wait(1500); is('the new one is named', (await sum('new plan')) === 'Demo Large'); is('and costs', /[1-9]/.test(await sum('total today'))); await press('Next Step'); await until(`document.querySelector('main').innerText.includes('Memory')`, 'its choices'); writeFileSync(join(out, 'upgrade.png'), await page.shot());
    await go(`/services/${service}`); if (await run(`${see}.some((e) => e.innerText.trim() === 'Cancel')`)) { await press('Cancel'); await until(`!!document.querySelector('[role=dialog] textarea')`, 'the box to cancel'); await run(`(() => { const e = document.querySelector('[role=dialog] select'); e.value = 'immediate'; e.dispatchEvent(new Event('change', { bubbles: true })); })()`); await wait(500); is('warns', await run(`document.querySelector('[role=dialog]').innerText.includes('immediately')`)); writeFileSync(join(out, 'cancel.png'), await page.shot()); }

    // Account
    await go('/account/notifications'); const mark = `document.querySelector('.roost-switch:not(:disabled)')`, was = await run(`${mark}.checked`); await run(`${mark}.click()`); await press('Save'); await wait(800); await go('/account/notifications'); is('a switch is kept', (await run(`${mark}.checked`)) !== was); await run(`${mark}.click()`); await press('Save'); await wait(800);
    await go('/account/security'); is('this device first', await run(`document.querySelector('.roost-sign[data-tone=running]')?.closest('li') === document.querySelector('.roost-sign[data-tone=running]')?.closest('ul').firstElementChild`)); await press('Enable two-factor authentication'); await until(`!!document.querySelector('[role=dialog] img')`, 'the code to scan'); await wait(400); writeFileSync(join(out, 'two.png'), await page.shot());
    if (await run(`!!document.querySelector('.roost-fits')`)) {
        const many = await run(`document.querySelectorAll('.roost-fits > *:not(.roost-surplus)').length`);
        await send('Emulation.setDeviceMetricsOverride', { width: 1030, height: 900, deviceScaleFactor: 1, mobile: false }); await wait(600);
        is('the menu stays one line, the rest is under More', await run(`(() => { const nav = document.querySelector('.roost-fits'), seen = [...nav.children].filter((e) => e.offsetWidth), y = new Set(seen.map((e) => Math.round(e.getBoundingClientRect().y + e.offsetHeight / 2))); return nav.scrollWidth <= nav.clientWidth + 1 && y.size === 1 && (seen.length === ${many} || nav.querySelectorAll('.roost-surplus-list a').length >= ${many} - seen.length + 1); })()`));
        await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 900, deviceScaleFactor: 1, mobile: false }); await wait(400);
    }
    is('every page of the account has its place', await run(`(() => { const all = [...document.querySelectorAll('.roost-mine-list a')]; return all.length >= 4 && all.filter((e) => e.dataset.status === 'active').length === 1 && all.find((e) => e.dataset.status === 'active').pathname === location.pathname; })()`));
    await go('/account'); await press('Update'); await wait(700); is('saved', /updated|saved/i.test(await run('document.body.innerText'))); await go('/account/credits'); is('a way is chosen', await run(`!!document.querySelector('.roost-choose input:checked')`));
    is('no errors in the browser', page.errors.length === 0, [...new Set(page.errors)].slice(0, 4).join(' | '));
} catch (e) { is('stopped', false, e.stack.slice(0, 400)); writeFileSync(join(out, 'stopped.png'), await page.shot().catch(() => '')); }
console.log(`${right} right, ${wrong} wrong`); await page.leave(); process.exit(wrong ? 1 : 0);
