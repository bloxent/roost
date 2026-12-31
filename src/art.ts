import games from '../php/games.json';
import { words } from './world/pick';

/** The number of the game some words speak of, as php/GamePictures.php finds it. */
export function gameOf(texts: readonly (string | null | undefined)[]): number | null {
    for (const text of texts) {
        const list = (text ?? '').toLowerCase().split(/[^a-z0-9]+/).filter(Boolean);
        const found = new Set([...words(text ?? ''), ...list.map((word, at) => word + (list[at + 1] ?? ''))]);
        const game = (games as [string, number, string][]).find(([, , names]) => names.split(' ').some((name) => found.has(name)));
        if (game) return game[1] || null;
    }
    return null;
}
export const artOf = (app: number, kind: 'hero' | 'tall' | 'wide' | 'logo') => `/extensions/roost/game/${app}/${kind}`;
