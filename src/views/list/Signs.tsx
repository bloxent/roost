import { UsersRound } from 'lucide-react';
import { cn } from '@pterodactyl/sdk';
import type { ServerListItem } from '@pterodactyl/sdk/theme';
import { useNeeds } from '../../shell/signs';
import { t } from '../../lang';

/** Beside the state of a server: what it needs, and how many people are on it. Nothing at all most of the time. */
export default function Signs({ item, plain = false }: { item: Pick<ServerListItem, 'uuid' | 'state'>; /** On the face of a list and not on a picture. */ plain?: boolean }) {
    const { needs, people } = useNeeds(item);
    const face = cn('inline-flex w-fit max-w-full items-center gap-1.5 text-xs font-medium', plain ? 'whitespace-nowrap' : 'roost-plate px-2.5 py-1');
    return (
        <>
            {people !== null && (
                <span className={cn(face, 'tabular-nums')} title={t('People on it')}>
                    <UsersRound className='size-3.5 shrink-0' aria-hidden />
                    <span className='sr-only'>{t('People on it')}</span>{' '}
                    <bdi>{people}</bdi>
                </span>
            )}
            {needs.map((one) => (
                <span key={one.id} data-need={one.id} className={face}>
                    <span className={cn('size-2 shrink-0 rounded-[2px]', one.bad ? 'bg-destructive' : 'bg-warning')} aria-hidden />
                    <span className='truncate'>{one.text}</span>
                </span>
            ))}
        </>
    );
}
