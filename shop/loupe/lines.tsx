import { createRoot } from 'react-dom/client';
import { flushSync } from 'react-dom';
import NamedIcon, { loadIconNames } from '@/components/elements/NamedIcon';
import type { Content } from '../../src/content';
import { lines } from '../../src/drawn';

/** The icons somebody chose in place of others, as lines, before the styles that need them are written. */
export async function loadLines({ rules, icons }: Pick<Content, 'rules' | 'icons'>): Promise<void> {
    const names = [...new Set([...Object.values(icons), ...rules.map(({ set }) => set.icon)])].filter((name): name is string => typeof name === 'string' && !name.startsWith('own:') && !lines.get()[name]);
    if (!names.length) return;
    await loadIconNames();
    const box = document.createElement('div');
    const root = createRoot(box);
    flushSync(() => root.render(names.map((name) => <NamedIcon key={name} name={name} />)));
    const found = Object.fromEntries(names.map((name, at) => [name, box.children[at]?.outerHTML ?? '']).filter(([, svg]) => svg.startsWith('<svg')));
    root.unmount();
    if (Object.keys(found).length) lines.set({ ...lines.get(), ...found });
}
