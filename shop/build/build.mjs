// Builds the shop side from the source of the panel side: node shop/build/build.mjs. Nothing about the look is written twice.
//   settings, landscapes, fonts, colours and styles come from ../../src and ../../php, buttons and fields from the panel's own recipes.
import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs'; import { gzipSync } from 'node:zlib';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { build, createServer } from 'vite';

const here = dirname(fileURLToPath(import.meta.url)), root = resolve(here, '../..'), out = resolve(here, '../Roost');
const kit = resolve(process.env.KIT ?? resolve(root, '../../kit/panel'));
const sdk = resolve(root, 'node_modules/@pterodactyl/sdk');
const alias = { '@pterodactyl/sdk-skins': `${sdk}/classic/skins/index.ts`, 'class-variance-authority': `${kit}/node_modules/class-variance-authority/dist/index.mjs`, 'tailwind-merge': `${kit}/node_modules/tailwind-merge/dist/bundle-mjs.mjs`, clsx: `${kit}/node_modules/clsx/dist/clsx.mjs` };
const write = (name, value) => writeFileSync(resolve(out, name), typeof value === 'string' ? value : JSON.stringify(value));

mkdirSync(resolve(out, 'data'), { recursive: true });
const server = await createServer({ root, configFile: false, appType: 'custom', logLevel: 'error', server: { middlewareMode: true, hmr: false, ws: false, fs: { strict: false } }, optimizeDeps: { noDiscovery: true }, resolve: { alias }, ssr: { noExternal: true, external: ['react', 'lucide-react'] } });
try {
    const { pieces } = await server.ssrLoadModule('/shop/build/pieces.mts');
    write('data/pieces.json', pieces);
    // Whole designs, with every colour worked out, so that the shop can offer the same ones by name.
    const { designs, groups } = await server.ssrLoadModule('/src/designer/designs.ts');
    const { mix, colors } = await server.ssrLoadModule('/src/palette.ts');
    // The line under a design, in the words the panel has for it.
    const { keyOf } = await server.ssrLoadModule('/src/key.ts');
    const words = Object.fromEntries(['ar', 'de', 'es', 'fr', 'ru', 'zh'].map((tongue) => [tongue, Object.fromEntries([...readFileSync(resolve(root, `resources/lang/${tongue}/ui.php`), 'utf8').matchAll(/^ {4}'(\w+)' => '((?:[^'\\]|\\.)*)',$/gm)].map(([, key, text]) => [key, text.replace(/\\(.)/g, '$1')]))]));
    const upper = (one) => one[0].toUpperCase() + one.slice(1);
    // Roost as it comes: every value at its start. The first one, because it is what the pictures of the panel show.
    const kept = [...readFileSync(resolve(root, 'php/Shop.php'), 'utf8').match(/const array KEPT = \[([^\]]*)\]/)[1].matchAll(/'(\w+)'/g)].map(([, key]) => key);
    const plain = {
        id: 'roost', name: 'Roost', kind: 'Every kind of server', line: 'Every server has its own world, the menu stands at the side',
        lines: {
            ar: 'لكل خادم عالمه، والقائمة على الجانب', de: 'Jeder Server hat seine eigene Welt, das Menü steht an der Seite', es: 'Cada servidor tiene su mundo y el menú está al lado',
            fr: 'Chaque serveur a son monde, le menu est sur le côté', ru: 'У каждого сервера свой мир, меню стоит сбоку', zh: '每台服务器都有自己的世界，菜单在侧边',
        },
        group: groups.show, scene: 'blocks', settings: Object.fromEntries(Object.entries(JSON.parse(readFileSync(resolve(root, 'php/settings.json'), 'utf8'))).filter(([key, one]) => one.type !== 'image' && !kept.includes(key)).map(([key, one]) => [key, one.default ?? null])),
        boards: { home: [], server: [] },
    };
    write('data/designs.json', [plain, ...designs.map(({ id, name, kind, line, group, scene, recipe, settings, boards, art }) => {
        const all = mix(recipe);
        const palette = Object.fromEntries(['dark', 'light'].flatMap((scheme) => Object.keys(colors).map((color) => [scheme + upper(color), all[scheme][color]])));
        return { id, name, kind, line, lines: Object.fromEntries(Object.entries(words).map(([tongue, all]) => [tongue, all[keyOf(line)] ?? line])), group: groups[group], scene, art, settings: { ...palette, ...settings }, boards };
    })]);
} finally { await server.close(); }

/** The lines of an icon. Some names only lead to another one. */
async function lines(name) {
    const file = ['mjs', 'js'].map((end) => resolve(root, `node_modules/lucide-react/dist/esm/icons/${name}.${end}`)).find(existsSync);
    const { __iconNode: old, __iconData: now } = await import('file:///' + file.replaceAll('\\', '/'));
    const other = /from '\.\/([a-z0-9-]+)\.m?js'/.exec(readFileSync(file, 'utf8'))?.[1];
    return now?.node ?? old ?? lines(other);
}
const icons = 'house download pencil shopping-bag shopping-cart layout-dashboard layers receipt life-buoy user-round user-cog shield-check wallet credit-card bell log-out log-in sun moon menu x search arrow-right arrow-left check chevron-down chevron-right chevron-left copy globe trash-2 plus minus server cpu memory-stick hard-drive map-pin clock calendar-days external-link gamepad-2 megaphone users package settings info circle-check triangle-alert circle-x key-round languages message-circle send palette circle-arrow-up'.split(' ');
write('data/icons.json', Object.fromEntries(await Promise.all(icons.map(async (name) => {
    const node = await lines(name);
    return [name, node.map(([tag, { key, ...at }]) => `<${tag} ${Object.entries(at).map(([k, v]) => `${k}="${v}"`).join(' ')}/>`).join('')];
}))));
// The signs over the field for a message (EasyMDE), as masks.
const signs = { bold: 'bold', italic: 'italic', strikethrough: 'strikethrough', link: 'link', heading: 'heading', quote: 'text-quote', code: 'code', 'unordered-list': 'list', 'ordered-list': 'list-ordered', undo: 'undo-2', redo: 'redo-2' };
writeFileSync(resolve(here, 'signs.css'), (await Promise.all(Object.entries(signs).map(async ([name, icon]) => {
    const body = (await lines(icon)).map(([tag, { key, ...at }]) => `<${tag} ${Object.entries(at).map(([k, v]) => `${k}='${v}'`).join(' ')}/>`).join('');
    return `.EasyMDEContainer .editor-toolbar .${name} { --sign: url("data:image/svg+xml,${encodeURIComponent(`<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='#000' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'>${body}</svg>`)}"); }\n`;
}))).join(''));
for (const name of ['details.json', 'scenes.json'])  cpSync(resolve(root, 'php', name), resolve(out, name));
for (const name of ['settings.json', 'games.json']) cpSync(resolve(root, 'php', name), resolve(out, 'data', name));
// One class for both sides; only its place differs.
write('GamePictures.php', readFileSync(resolve(root, 'php/GamePictures.php'), 'utf8').replace('namespace Roost;', 'namespace Paymenter\\Extensions\\Others\\Roost;'));

// What Loupe sends is checked by the same rules on both sides, and earlier designs are kept the same way.
const ours = (name, ...more) => write(name, more.reduce((text, [from, to]) => { if (!text.includes(from)) throw new Error(`${name}: "${from}" is gone`); return text.replaceAll(from, to); }, readFileSync(resolve(root, 'php', name), 'utf8').replaceAll('\r\n', '\n')));
const space = ['namespace Roost;', 'namespace Paymenter\\Extensions\\Others\\Roost;'];
ours('Content.php', space, ['bool SHOP = false', 'bool SHOP = true']);
ours('Versions.php', space, ['use Pterodactyl\\Services\\Extensions\\ExtensionRepository;\n', ''], ['ExtensionRepository $extensions', 'Store $extensions'], ['Look::declared()', 'Design::declared()']);
// Every icon an owner can choose for a block. Only read when a design is saved.
const { default: every } = await import('file:///' + resolve(root, 'node_modules/lucide-react/dynamicIconImports.mjs').replaceAll('\\', '/')).catch(() => ({ default: null }));
const allNames = every ? Object.keys(every) : readdirSync(resolve(root, 'node_modules/lucide-react/dist/esm/icons')).filter((one) => /\.m?js$/.test(one) && !one.startsWith('index')).map((one) => one.replace(/\.m?js$/, ''));
write('data/lines.json', Object.fromEntries((await Promise.all(allNames.map(async (name) => { try { return [name, (await lines(name)).map(([tag, { key, ...at }]) => `<${tag} ${Object.entries(at).map(([k, v]) => `${k}="${v}"`).join(' ')}/>`).join('')]; } catch { return null; } }))).filter(Boolean)));

rmSync(resolve(out, 'dist'), { recursive: true, force: true });
await build({
    root, configFile: false, logLevel: 'warn', base: './', publicDir: false, resolve: { alias },
    build: { outDir: resolve(out, 'dist'), emptyOutDir: false, assetsInlineLimit: 0, cssCodeSplit: false,
        rollupOptions: { input: resolve(here, 'shop.ts'), output: { entryFileNames: 'shop.js', assetFileNames: (file) => (file.names?.[0]?.endsWith('.css') ? 'shop.css' : 'fonts/[name].[hash][extname]') } } },
});
// The admin area: only the colours, letters and corners of the panel's style, in a file of its own beside Filament's.
const theme = readFileSync(resolve(root, 'src/theme.css'), 'utf8').replaceAll('\r\n', '\n'), [from, until] = [theme.indexOf(':where(:root) {'), theme.indexOf('/* ---------- Worlds ---------- */')];
if (from < 0 || until < from) throw new Error('src/theme.css: the part with the colours is gone');
const there = (css) => css.replace(/(^|[\s,])\.light(?=[\s,{])/g, '$1html:not(.dark)'); // Filament only knows "dark"
const own = readFileSync(resolve(root, 'src/colors.css'), 'utf8').replaceAll('\r\n', '\n');
writeFileSync(resolve(here, 'tokens.css'), there(`/* Written by build.mjs. */\n${own.slice(0, own.indexOf('[data-scene='))}${theme.slice(from, until)}`));
await build({
    root, configFile: false, logLevel: 'warn', base: './', publicDir: false,
    build: { outDir: resolve(out, 'dist'), emptyOutDir: false, assetsInlineLimit: 0,
        rollupOptions: { input: resolve(here, 'admin.css'), output: { entryFileNames: 'admin-empty.js', assetFileNames: (file) => (file.names?.[0]?.endsWith('.css') ? 'admin.css' : 'fonts/[name].[hash][extname]') } } },
});
rmSync(resolve(out, 'dist/admin-empty.js'), { force: true });
// Loupe for the pages of the shop: the files of ../../src/designer with the panel's own pieces around them. Only its owner ever loads it.
const loupe = resolve(root, 'shop/loupe'), scripts = resolve(kit, 'resources/scripts');
const { words: said } = await import('../../scripts/lang.mjs');
const texts = { name: 'roost-files', enforce: 'pre', resolveId(id, from) { return id === './files' && from?.replaceAll('\\', '/').endsWith('/src/lang.ts') ? this.resolve('virtual:words', from) : null; } };
process.env.NODE_ENV = 'production'; // the server above asked for the pieces of development
rmSync(resolve(out, 'loupe'), { recursive: true, force: true });
await build({
    root, configFile: false, logLevel: 'error', base: './', mode: 'production', oxc: { jsx: { runtime: 'automatic', development: false } }, publicDir: false, plugins: [texts, said()],
    define: { 'process.env.NODE_ENV': '"production"' },
    resolve: { dedupe: ['react', 'react-dom', 'lucide-react'], alias: [
        { find: /^@pterodactyl\/sdk$/, replacement: `${loupe}/sdk.tsx` }, { find: /^@pterodactyl\/sdk\/theme$/, replacement: `${loupe}/theme.ts` },
        { find: /^@tanstack\/react-router$/, replacement: `${loupe}/router.tsx` }, { find: /^@\/views\/theme$/, replacement: `${loupe}/theme.ts` },
        ...['react-dom', 'react', 'lucide-react'].map((name) => ({ find: new RegExp(`^${name}(?=/|$)`), replacement: `${kit}/node_modules/${name}` })),
        { find: /^sonner$/, replacement: `${kit}/node_modules/sonner` }, { find: /^@\//, replacement: `${scripts}/` }, ...Object.entries(alias).map(([find, replacement]) => ({ find, replacement })),
    ] },
    build: { outDir: resolve(out, 'loupe'), emptyOutDir: true, assetsInlineLimit: 0, cssCodeSplit: false, modulePreload: false,
        rollupOptions: { input: { studio: `${loupe}/studio.tsx`, preview: `${loupe}/preview.tsx` }, output: { codeSplitting: { groups: [
            { name: 'words', priority: 2, test: (id) => /src\/(lang|key|shell\/shared)\.tsx?$|shop\/loupe\/theme\.ts$|words-ui$|node_modules\/(react|scheduler)\//.test(id.replaceAll('\\', '/')) },
            { name: 'all', priority: 1, test: (id) => !/shop\/loupe\/(studio|preview)(-page)?\.tsx|words-ui/.test(id.replaceAll('\\', '/')) },
        ] }, entryFileNames: '[name].js', chunkFileNames: 'part-[hash].js', assetFileNames: (file) => (file.names?.[0]?.endsWith('.css') ? 'loupe.css' : 'font-[hash][extname]') } } },
});
// Every file goes through PHP there, so it is packed here once instead of at every request.
for (const folder of ['dist', 'loupe']) for (const name of readdirSync(resolve(out, folder))) if (/\.(js|css)$/.test(name)) writeFileSync(resolve(out, folder, `${name}.gz`), gzipSync(readFileSync(resolve(out, folder, name)), { level: 9 }));
console.log('shop side built:', resolve(out, 'dist'));
