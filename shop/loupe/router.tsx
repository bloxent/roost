/** The panel's buttons can be links of its router. In Loupe of the shop none is. */
import type { ReactNode } from 'react';

export const Link = ({ to, children, ...more }: { to?: string; children?: ReactNode }) => <a href={to} {...more}>{children}</a>;
export const useLocation = () => location;
export const useRouter = () => ({ invalidate: () => location.reload() });
