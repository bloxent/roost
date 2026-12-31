/** What the shop writes into the page of Loupe and into the page it shows, in place of the panel's own configuration. */
export interface Given {
    readonly url: string;
    readonly token: string;
    readonly settings: Record<string, unknown>;
    readonly content: Record<string, unknown> | null;
    /** The pages to look at, in groups with a name. */
    readonly pages?: readonly (readonly [string, readonly (readonly [string, string])[]])[];
    readonly back?: string;
    readonly name?: string;
    readonly logo?: string | null;
}
let read: Given | undefined;
export const given = (): Given => (read ??= JSON.parse(document.getElementById('roost-loupe')?.textContent ?? '{}') as Given);
