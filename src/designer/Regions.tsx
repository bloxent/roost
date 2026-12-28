import { useEffect, useMemo, useState } from 'react';
import { Button, Input, Select, Spinner, http } from '@pterodactyl/sdk';
import { countries } from '../own/flags';
import { FlagOf, countryOf } from '../shell/Region';
import { Heading } from './Controls';
import { why } from './why';
import { t } from '../lang';

interface Location {
    readonly id: number;
    readonly short: string;
    readonly long: string | null;
    readonly flag: string | null;
    readonly name: string | null;
}
const URL = '/api/admin/extensions/roost/places';

/** Country and region of each location of the panel. They belong to this panel and not to its design, so they have a button of their own. */
export default function Regions() {
    const [kept, setKept] = useState<readonly Location[] | null>(null);
    const [list, setList] = useState<readonly Location[]>([]);
    const [wrong, setWrong] = useState<string | null>(null);
    const [saving, setSaving] = useState(false);
    const take = (places: readonly Location[]) => (setKept(places), setList(places));
    useEffect(() => {
        http.get<{ places: Location[] }>(URL).then(({ data }) => take(data.places), (cause: unknown) => (take([]), setWrong(why(cause))));
    }, []);
    const all = useMemo(() => [{ value: '', label: t('No flag') }, ...countries.map((code) => ({ value: code, label: countryOf(code) })).sort((a, b) => a.label.localeCompare(b.label))], []);
    const change = (id: number, part: Partial<Location>) => setList(list.map((one) => (one.id === id ? { ...one, ...part } : one)));
    const save = async () => {
        setSaving(true);
        try {
            const { data } = await http.put<{ places: Location[] }>(URL, { places: list.filter((one) => one.flag || one.name?.trim()).map(({ id, flag, name }) => ({ id, flag, name: name?.trim() || null })) });
            take(data.places);
            setWrong(null);
        } catch (cause) {
            setWrong(why(cause));
        }
        setSaving(false);
    };

    return (
        <>
            <Heading>{t('Where the servers are')}</Heading>
            <p className='text-xs text-muted-foreground'>{t('A flag and a name for each location of the panel. They show on the servers there, once you set them, and only to people with a server in that place.')}</p>
            {!kept ? (
                <Spinner centered />
            ) : (
                <ul className='space-y-3'>
                    {list.map((one) => (
                        <li key={one.id} className='space-y-1.5'>
                            <p dir='auto' className='flex items-center gap-2 text-sm'>
                                {one.flag && <FlagOf code={one.flag} />}
                                <span className='truncate'>{one.long || one.short}</span>
                            </p>
                            <div className='grid grid-cols-2 gap-2 *:min-w-0'>
                                <label htmlFor={`roost-country-${one.id}`} className='sr-only'>{t('Country of {{name}}', { name: one.short })}</label>
                                <Select id={`roost-country-${one.id}`} value={one.flag ?? ''} options={all} onChange={(value) => change(one.id, { flag: String(value) || null })} />
                                <Input aria-label={t('Region of {{name}}', { name: one.short })} placeholder={one.flag ? countryOf(one.flag) : t('Region')} maxLength={40} value={one.name ?? ''} onChange={(event) => change(one.id, { name: event.currentTarget.value })} />
                            </div>
                        </li>
                    ))}
                </ul>
            )}
            {wrong && <p role='alert' className='text-xs text-destructive'>{wrong}</p>}
            {kept && list !== kept && (
                <Button size='small' disabled={saving} onClick={() => void save()}>
                    {t('Save the places')}
                </Button>
            )}
        </>
    );
}
