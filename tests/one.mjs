// One design, measured: opens pages of the panel and looks at every box somebody can see. A box is an element with a colour or a line of its own, at least 120 by 48.
// Its colour has to be one of the design's surfaces, its corners round, its letters in the design's fonts and readable, and nothing may lie on top of words or stick out.
// node tests/one.mjs <url> <out folder> <name=path>...   PANEL_PASSWORD, PANEL_USER, DESIGN_SCHEME (dark), WIDTH (1440). Prints one line per page and writes all.json with the details.
import { mkdirSync, writeFileSync } from 'node:fs';
import { browser, wait } from './chrome.mjs';
const [base, out, ...pages] = process.argv.slice(2); mkdirSync(out, { recursive: true });
const scheme = process.env.DESIGN_SCHEME ?? 'dark', width = +(process.env.WIDTH ?? 1440), found = {};
const look = `(() => {
  const root = document.documentElement, css = getComputedStyle(root), flat = css.getPropertyValue('--box-line').trim() === 'transparent' || css.getPropertyValue('--box-line').trim() === '#0000', canvas = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
  const rgb = (c) => { canvas.clearRect(0, 0, 1, 1); canvas.fillStyle = '#0000'; canvas.fillStyle = c; canvas.fillRect(0, 0, 1, 1); return [...canvas.getImageData(0, 0, 1, 1).data]; };
  const probe = document.createElement('i'); document.body.append(probe);
  const token = (t) => { probe.style.background = 'var(' + t + ')'; return rgb(getComputedStyle(probe).backgroundColor); };
  const surfaces = ['--background','--card','--secondary','--muted','--input','--popover','--sidebar','--c-surface','--c-raised','--c-console','--c-menu'].map((t) => [t, token(t)]).filter(([, c]) => c[3]);
  const calls = ['--primary','--destructive','--c-running','--c-waiting','--c-danger','--c-primary','--accent','--foreground','--c-chart1','--c-chart2'].map((t) => [t, token(t)]); probe.remove();
  const near = (a, b, d = 7) => Math.abs(a[0]-b[0]) <= d && Math.abs(a[1]-b[1]) <= d && Math.abs(a[2]-b[2]) <= d;
  const seen = (e) => { const r = e.getBoundingClientRect(), s = getComputedStyle(e); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && +s.opacity > 0.05; };
  const lum = (c) => { const f = c.slice(0, 3).map((v) => (v /= 255) <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4); return 0.2126 * f[0] + 0.7152 * f[1] + 0.0722 * f[2]; };
  const over = (a, b) => { const k = a[3] / 255; return [0, 1, 2].map((i) => a[i] * k + b[i] * (1 - k)).concat(255); };
  const under = (e) => { const stack = []; for (let n = e; n; n = n.parentElement) { const s = getComputedStyle(n); if (s.backgroundImage !== 'none') return null; const c = rgb(s.backgroundColor); if (c[3]) { stack.push(c); if (c[3] === 255) break; } } return stack.reverse().reduce((a, b) => over(b, a), token0); };
  const token0 = surfaces[0][1], where = (e) => { const o = e.closest('[data-extension-id],[data-extension]'); return e.tagName.toLowerCase() + (e.dataset.ui ? '[' + e.dataset.ui + '/' + (e.dataset.part ?? '') + ']' : '') + '.' + String(e.className?.baseVal ?? e.className).split(/\\s+/).slice(0, 5).join('.') + ' "' + (e.innerText ?? '').trim().slice(0, 28).replace(/\\n/g, ' / ') + '"'; };
  const main = document.querySelector('main') ?? document.body, bad = { colour: [], corner: [], font: [], contrast: [], line: [], edge: [], cut: [] }, boxes = {}; let count = 0;
  const fonts = [css.getPropertyValue('--font-sans'), css.getPropertyValue('--font-mono'), css.getPropertyValue('--roost-headline'), getComputedStyle(document.body).fontFamily].join(' ').toLowerCase();
  for (const e of main.querySelectorAll('*')) {
    if (e.closest('svg, canvas, .xterm, .roost-world, .roost-art, .monaco-editor, .cm-editor, iframe') || !seen(e)) continue;
    const r = e.getBoundingClientRect(), s = getComputedStyle(e), c = rgb(s.backgroundColor), line = ['Top','Right','Bottom','Left'].filter((k) => parseFloat(s['border' + k + 'Width']) > 0 && rgb(s['border' + k + 'Color'])[3] > 20);
    if (r.width >= 120 && r.height >= 48 && (c[3] > 40 || line.length === 4) && !/^(BUTTON|A|INPUT|SELECT|TEXTAREA|IMG|VIDEO|TR|TD|TH|THEAD|TBODY)$/.test(e.tagName)) {
      count++; const real = c[3] === 255 ? c : over(c, under(e.parentElement) ?? token0);
      if (c[3] > 40) { const t = surfaces.find(([, one]) => near(one, real)); if (!t) bad.colour.push(where(e) + ' ' + s.backgroundColor); else boxes[t[0]] = (boxes[t[0]] ?? 0) + 1; }
      const flush = r.left <= 1 && r.right >= innerWidth - 1, inner = getComputedStyle(e.parentElement).overflow !== 'visible' || line.length === 1;
      if (!flush && !inner && [s.borderTopLeftRadius, s.borderTopRightRadius, s.borderBottomLeftRadius, s.borderBottomRightRadius].every((x) => parseFloat(x) < 3)) bad.corner.push(where(e));
      if (line.length === 4 && flat && !e.matches('input,textarea,select,button,a,label,[role=button],[role=radio],[role=combobox]') && !e.closest('[contenteditable]')) bad.edge.push(where(e));
      if (line.length === 1 && parseFloat(s['border' + line[0] + 'Width']) >= 3) bad.line.push(where(e));
    }
    const words = [...e.childNodes].some((n) => n.nodeType === 3 && n.data.trim().length > 1);
    if (words) {
      if (!fonts.includes(s.fontFamily.split(',')[0].replaceAll('"', '').toLowerCase())) bad.font.push(where(e) + ' ' + s.fontFamily.slice(0, 30));
      const ground = under(e); if (ground && !e.closest('[disabled],[aria-disabled=true],[data-disabled],.sr-only') && r.width > 2) { const ink = over(rgb(s.color), ground), [x, y] = [lum(ink), lum(ground)].sort((a, b) => b - a), k = (x + 0.05) / (y + 0.05), big = parseFloat(s.fontSize) >= 24 || (parseFloat(s.fontSize) >= 18.6 && +s.fontWeight >= 700); let fade = 1; for (let n = e; n; n = n.parentElement) fade *= +getComputedStyle(n).opacity; if (k < (big ? 3 : 4.5) - 0.05 && fade > 0.9) bad.contrast.push(where(e) + ' ' + k.toFixed(1)); }
      if (e.scrollWidth > e.clientWidth + 2 && s.overflowX === 'visible' && s.display !== 'inline' && e.clientWidth) bad.cut.push(where(e));
    }
  }
  const icons = [...main.querySelectorAll('svg')].filter((v) => { if (!seen(v) || v.closest('button, a, [role=switch], [data-ui=alert], .roost-world, [role=img]')) return false; const p = v.parentElement, r = p.getBoundingClientRect(), s = getComputedStyle(p); return rgb(s.backgroundColor)[3] > 30 && r.width < 72 && Math.abs(r.width - r.height) < 4 && p.childElementCount === 1 && !p.innerText.trim(); }).map((v) => where(v.parentElement));
  for (const k in bad) bad[k] = [...new Set(bad[k])]; bad.tile = [...new Set(icons)]; bad.wide = root.scrollWidth > innerWidth + 1 ? [String(root.scrollWidth - innerWidth)] : [];
  return { title: document.title, path: location.pathname, count, boxes, bad, words: main.innerText.length };
})()`;
const lanes = [[], [], []]; pages.forEach((one, at) => lanes[at % 3].push(one));
await Promise.all(lanes.filter((one) => one.length).map(async (lane) => {
    const page = await browser(); await page.send('Emulation.setDeviceMetricsOverride', { width, height: width < 500 ? 844 : 1000, deviceScaleFactor: 1, mobile: width < 500 }); await page.signIn(base, process.env.PANEL_USER ?? 'admin');
    await page.send('Network.setCookie', { name: 'pterodactyl_scheme', value: scheme, url: base });
    for (const one of lane) {
        const at = one.indexOf('='), name = one.slice(0, at), path = one.slice(at + 1);
        try {
            await page.send('Page.navigate', { url: base + path }); let last = -1;
            for (let i = 0; i < 24; i++) { await wait(500); const now = await page.run(`document.querySelector('main')?.innerText.length ?? 0`).catch(() => -1); if (i > 3 && now === last && now > 30 && !(await page.run(`!!document.querySelector('main [aria-busy=true], main [data-ui=spinner]')`))) break; last = now; }
            const got = found[name] = await page.run(look); const count = Object.values(got.bad).reduce((a, b) => a + b.length, 0);
            console.log(count ? 'LOOK ' : 'right', name, `${got.count} boxes`, Object.entries(got.bad).filter(([, b]) => b.length).map(([k, b]) => `${k} ${b.length}`).join(', '), got.words < 40 ? 'EMPTY' : '');
            writeFileSync(`${out}/${name}.png`, await page.shot());
        } catch (cause) { found[name] = { failed: cause.message }; console.log('FAILED', name, cause.message.slice(0, 100)); }
    }
    await page.leave();
}));
writeFileSync(`${out}/all.json`, JSON.stringify(found, null, 1)); process.exit(0);
