/** Whether this is a page of the shop (shop/loupe). Loupe is the same on both sides; only the pages differ. */
export const inShop = typeof document !== 'undefined' && document.documentElement.dataset.side === 'shop';
/** The pages Loupe can open there, in groups, as the shop wrote them into its page. */
export const shopPages = () => (inShop ? JSON.parse(document.getElementById('roost-loupe')?.textContent ?? '{}') : {}) as { pages?: [string, [string, string][]][]; back?: string };
