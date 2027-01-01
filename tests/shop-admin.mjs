// The admin area of the shop in the colours of a design: every text can be read, light and dark are shared with the shop, nothing sticks out.
// node tests/shop-admin.mjs <shop url> <out folder> [page …]. PANEL_PASSWORD is the one of the test owner. It changes nothing. The page Bloxent has to be there.
import { mkdirSync, writeFileSync } from 'node:fs'; import { join } from 'node:path';
import { browser, wait } from './chrome.mjs';
const [shop, out, ...given] = process.argv.slice(2); mkdirSync(out, { recursive: true });
let right = 0, wrong = 0; const is = (name, ok, more = '') => { ok ? right++ : wrong++; if (!ok) console.log('WRONG', name, more); };
const page = await browser(), { send, run } = page;
const until = async (js, times = 40) => { for (let i = 0; i < times; i++) { if (await run(js).catch(() => false)) return true; await wait(200); } return false; };
const go = async (path) => { await send('Page.navigate', { url: shop + path }); await wait(500); is(`page ${path}`, await until(`document.readyState === 'complete' && !!window.Livewire`)); await wait(250); };
const look = `(() => {
  const c = document.createElement('canvas').getContext('2d', { willReadFrequently: true }), known = {};
  const rgb = (v) => known[v] ??= (() => { c.clearRect(0, 0, 1, 1); c.fillStyle = '#000'; c.fillStyle = v; c.fillRect(0, 0, 1, 1); const d = c.getImageData(0, 0, 1, 1).data; return [d[0], d[1], d[2], d[3] / 255]; })();
  const over = (a, b) => [0, 1, 2].map((i) => a[i] * a[3] + b[i] * (1 - a[3])).concat(1);
  const under = (e) => { const all = []; for (let n = e; n; n = n.parentElement) { const s = getComputedStyle(n), v = rgb(s.backgroundColor); if (s.backgroundImage.includes('url')) return null; if (v[3] > 0) all.push(v); if (v[3] === 1) break; } return all.reverse().reduce((g, v) => over(v, g), [255, 255, 255, 1]); };
  const lum = (v) => { const [r, g, b] = v.map((x) => (x /= 255) <= 0.03928 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
  const bad = {}; let texts = 0; const walk = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
  while (walk.nextNode()) { const t = walk.currentNode.data.trim(), e = walk.currentNode.parentElement; if (!t || e.closest('script,style,noscript,[disabled],.fi-disabled,.sr-only,.bxy-paper i')) continue; const r = e.getBoundingClientRect(), s = getComputedStyle(e); if (r.width < 3 || r.height < 3 || s.visibility !== 'visible' || !e.checkVisibility({ opacityProperty: true })) continue;
    const g = under(e); if (!g) continue; texts++; const k = over(rgb(s.color), g), [a, b] = [lum(k), lum(g)].sort((x, y) => y - x), is = (a + 0.05) / (b + 0.05), need = parseFloat(s.fontSize) >= 24 ? 3 : 4.5; if (is < need) bad[e.className.toString().slice(0, 60) + ' «' + t.slice(0, 24) + '»'] = is.toFixed(2); }
  return { texts, bad, wide: document.documentElement.scrollWidth - innerWidth, font: getComputedStyle(document.body).fontFamily.split(',')[0], blue: getComputedStyle(document.querySelector('.fi-sidebar-item.fi-active .fi-sidebar-item-btn') ?? document.body).backgroundColor, dark: document.documentElement.classList.contains('dark') };
})()`;
try {
    await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 900, deviceScaleFactor: 1, mobile: false });
    await go('/login'); await run(`(() => { const put = (css, v) => { const e = document.querySelector(css); e.value = v; e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new Event('change', { bubbles: true })); }; put('input[type=email]', 'admin@example.test'); put('input[type=password]', ${JSON.stringify(process.env.PANEL_PASSWORD)}); document.querySelector('input[type=password]').closest('form').requestSubmit(); })()`); is('signed in', await until(`location.pathname !== '/login'`));
    await go('/admin'); const pages = given.length ? given : [...new Set(await run(`[...document.querySelectorAll('.fi-sidebar a[href*="/admin"]')].map((a) => new URL(a.href).pathname)`))]; is('there is a menu', pages.length > 3, pages.length);
    for (const scheme of ['dark', 'light']) {
        await run(`localStorage.setItem('theme_mode', JSON.stringify('${scheme}'))`);
        for (const path of pages) {
            await go(path); const seen = await run(look), name = `${path} ${scheme}`;
            is(`${name}: as in the shop`, seen.dark === (scheme === 'dark')); is(`${name}: every text can be read`, Object.keys(seen.bad).length === 0, JSON.stringify(seen.bad).slice(0, 700)); is(`${name}: nothing sticks out`, seen.wide <= 0, seen.wide);
            if (Object.keys(seen.bad).length) writeFileSync(join(out, `bad${path.replaceAll('/', '-')}-${scheme}.png`), await page.shot());
        }
    }
    // The other way round: what is chosen here counts in the shop.
    await go(pages[0]); await run(`dispatchEvent(new CustomEvent('theme-changed', { detail: 'dark' }))`); await wait(200); is('chosen here, dark there', await run(`localStorage.getItem('theme_mode')`) === '"dark"'); await go('/'); is('the shop is dark', await run(`document.documentElement.classList.contains('dark')`));
    await go('/admin'); const one = '/admin/bloxent'; await run(`[...document.querySelectorAll('.fi-sidebar a')].find((a) => new URL(a.href).pathname === ${JSON.stringify(one)}).click()`); is('goes on without loading', await until(`location.pathname === ${JSON.stringify(one)}`)); await wait(600); const after = await run(look); is('and keeps the design', after.dark && Object.keys(after.bad).length === 0 && await run(`document.documentElement.getAttributeNames().some((n) => n.startsWith('data-roost'))`), JSON.stringify(after));
} catch (error) { is('no fault of the test', false, String(error)); }
console.log(`${right} right, ${wrong} wrong`); await page.close?.(); process.exit(wrong ? 1 : 0);
