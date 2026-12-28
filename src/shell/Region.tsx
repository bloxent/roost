import { Suspense, lazy } from 'react';
import { cn } from '@pterodactyl/sdk';
import { placeOf } from './mine';
import { tongue } from '../lang';

const Flag = lazy(() => import('../own/Flag'));
let names: Intl.DisplayNames | undefined;
/** The name of a country in the language of the page. */
export const countryOf = (code: string): string => {
    try {
        return (names ??= new Intl.DisplayNames(tongue, { type: 'region' })).of(code.toUpperCase()) ?? code.toUpperCase();
    } catch {
        return code.toUpperCase();
    }
};

export const FlagOf = ({ code }: { code: string }) => (
    <span className='roost-flag'>
        <Suspense>
            <Flag code={code} />
        </Suspense>
    </span>
);

/** Where a server stands, when the owner said it: a flag and the name of the region, or of the country. */
export default function Region({ node, className }: { node: string | null | undefined; className?: string }) {
    const place = placeOf(node);
    if (!place) return null;
    return (
        <span className={cn('inline-flex max-w-full min-w-0 items-center gap-1.5 text-xs text-muted-foreground', className)}>
            {place.flag && <FlagOf code={place.flag} />}
            <span dir='auto' className='truncate'>{place.name ?? (place.flag && countryOf(place.flag))}</span>
        </span>
    );
}
