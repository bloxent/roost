import { drawing } from '../../src/drawn';

/** What the owner did with the entries of the menu, as styles: other icons, another order, entries that are gone. */
export function menuCss({ hidden, order, icons }: { hidden: readonly string[]; order: Readonly<Record<string, readonly string[]>>; icons: Readonly<Record<string, string>> }): string[] {
    const at = (key: string) => `:root [data-key='${key.replace(/[^\w:./-]/g, '')}']`;
    return [
        ...Object.entries(order).flatMap(([area, ids]) => ids.map((id, index) => `${at(`${area}:${id}`)}{order:${index - ids.length} !important}`)),
        ...Object.entries(icons).flatMap(([key, icon]) => {
            const css = drawing(icon, null);
            return css.length ? [`${at(key)} svg{${css.map((one) => `${one} !important`).join(';')}}`, `${at(key)} svg>*{display:none !important}`] : [];
        }),
        ...hidden.map((key) => `${at(key)}{display:none !important}`),
    ];
}
