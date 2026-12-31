import { useEffect, useState } from 'react';
import { Copy } from 'lucide-react';
import { Button, http, toast } from '@pterodactyl/sdk';
import { t, tongue } from '../lang';
import { Heading } from './Controls';
import { why } from './why';

interface Joined {
    readonly shop: string | null;
    /** When it last asked, in seconds. */
    readonly at: number | null;
    readonly code: string | null;
}
const URL = '/api/admin/extensions/roost/shop';
const when = new Intl.DateTimeFormat(tongue, { dateStyle: 'medium', timeStyle: 'short' });

/** The shop (Paymenter) that wears the design of this panel. */
export default function Shop() {
    const [joined, setJoined] = useState<Joined | null>(null);
    const [busy, setBusy] = useState(false);
    const [failed, setFailed] = useState<string | null>(null);
    const ask = async (way: 'get' | 'post' | 'delete') => {
        setBusy(true);
        try {
            const { data } = await http[way]<Joined>(URL);
            setJoined(data);
            setFailed(null);
        } catch (cause) {
            setFailed(why(cause));
        }
        setBusy(false);
    };
    useEffect(() => void ask('get'), []);
    const copy = async () => {
        try {
            await navigator.clipboard.writeText(joined!.code!);
            toast.success(t('Copied. Put it into Roost in the settings of your shop.'));
        } catch {
            toast.error(t('The browser did not let us copy.'));
        }
    };

    return (
        <section aria-label={t('Your shop')} className='space-y-3 border-b border-border pb-4'>
            <Heading>{t('Your shop')}</Heading>
            {failed && <p role='alert' className='text-sm text-destructive'>{failed}</p>}
            {joined?.shop ? (
                <>
                    <p className='text-sm wrap-anywhere'>
                        <a href={joined.shop} target='_blank' rel='noreferrer' className='font-medium text-accent underline-offset-4 hover:underline'>{joined.shop}</a>
                    </p>
                    <p className='text-xs text-muted-foreground'>
                        {t('The shop wears this design. Whatever you save here shows there too.')}{' '}
                        {joined.at !== null && t('Last asked: {{time}}', { time: when.format(new Date(joined.at * 1000)) })}
                    </p>
                </>
            ) : (
                joined && <p className='text-xs text-muted-foreground'>{t('Paymenter can wear the same design. Install Roost there, copy the code here and put it into its settings.')}</p>
            )}
            {joined && (
                <div className='flex flex-wrap gap-2'>
                    {joined.code && (
                        <Button size='small' onClick={() => void copy()}>
                            <Copy className='size-4' aria-hidden />{' '}{t('Copy the code')}
                        </Button>
                    )}
                    <Button size='small' color={joined.code ? 'grey' : 'primary'} disabled={busy} onClick={() => void ask('post')}>
                        {joined.code ? t('Make a new code') : t('Make a code')}
                    </Button>
                    {joined.code && (
                        <Button size='small' color='grey' disabled={busy} onClick={() => void ask('delete')}>
                            {t('Part from the shop')}
                        </Button>
                    )}
                </div>
            )}
        </section>
    );
}
