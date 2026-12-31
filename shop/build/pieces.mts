// The recipes of the panel's own pieces (buttons, fields, cards ...), worked out for every state, so that the shop wears the same classes.
// Run by shop/build/build.mjs inside Vite. KIT is a panel source with its packages: it only lends cva and tailwind-merge.
import { cva } from 'class-variance-authority';
import { twMerge } from 'tailwind-merge';
import { classicSkins } from '@pterodactyl/sdk-skins';

type State = Record<string, string | boolean>;
type Recipe = string | { base?: string; variants?: Record<string, Record<string, string>>; compoundVariants?: Record<string, unknown>[] } | ((state: State) => string);
/** Only what the shop draws, with the states it can have. */
const wanted: Record<string, Record<string, readonly (string | boolean)[]>> = {
    Button: { color: ['primary', 'grey', 'green', 'red', 'orange'], size: ['xsmall', 'small', 'large', 'xlarge'], secondary: [false, true], loading: [false] },
    Card: {}, Alert: { type: ['success', 'info', 'warning', 'danger'] }, Input: { error: [false, true] }, TextArea: { error: [false, true] }, Label: { light: [false] }, Select: { error: [false, true] },
    Badge: { tone: ['neutral', 'success', 'warning', 'danger', 'info', 'accent'], size: ['sm', 'md'], variant: ['soft', 'solid'] },
    Dialog: { described: [false] }, DropdownMenu: {}, DropdownMenuItem: { described: [false], danger: [false, true], checked: [false] }, PageHeading: {}, Table: {}, ListRow: {}, Checkbox: {}, Switch: { described: [false] }, Pagination: {}, ProgressBar: {}, Tooltip: { side: ['top'] },
};
const each = (states: Record<string, readonly (string | boolean)[]>): State[] =>
    Object.entries(states).reduce<State[]>((all, [name, values]) => all.flatMap((one) => values.map((value) => ({ ...one, [name]: value }))), [{}]);
const classes = (recipe: Recipe, state: State) => {
    if (typeof recipe === 'string') return twMerge(recipe);
    if (typeof recipe === 'function') return twMerge(recipe(state));
    const { base, variants = {}, ...more } = recipe;
    return twMerge((cva(base, { ...more, variants } as never) as (state: State) => string)(state));
};
export const pieces = Object.fromEntries(
    Object.entries(wanted).map(([name, states]) => [
        name,
        { states: Object.fromEntries(Object.entries(states).map(([key, values]) => [key, values[0]])),
          parts: Object.fromEntries(Object.entries(classicSkins[name as 'Button'] as Record<string, Recipe>).map(([part, recipe]) => {
              const all = Object.fromEntries(each(states).map((state) => [Object.values(state).map(String).join(','), classes(recipe, state)]));
              const first = Object.values(all)[0];
              return [part, Object.values(all).every((one) => one === first) ? first : all];
          })) },
    ])
);
