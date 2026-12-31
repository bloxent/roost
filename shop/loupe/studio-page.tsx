// The page of Loupe in the shop: the studio of the panel, with the pages of the shop in the middle.
import './loupe.css';
import { createRoot } from 'react-dom/client';
import { useState } from 'react';
import { Toaster } from 'sonner';
import { setContent } from '../../src/content';
import { ready } from '../../src/lang';
import { given } from './panel';

setContent(given().content);
const Loupe = ({ Studio }: { Studio: typeof import('../../src/designer/Studio').default }) => {
    const [scheme, setScheme] = useState<'dark' | 'light'>(document.documentElement.classList.contains('light') ? 'light' : 'dark');
    const model = { scheme, setScheme, area: { kind: 'dashboard' }, links: [], brand: { name: given().name, logo: given().logo } };
    return <><Studio model={model as never} /><Toaster theme={scheme} position='bottom-right' dir={document.documentElement.dir === 'rtl' ? 'rtl' : 'ltr'} /></>;
};
void ready.then(() => import('../../src/designer/Studio')).then(({ default: Studio }) => createRoot(document.getElementById('roost-studio')!).render(<Loupe Studio={Studio} />));
