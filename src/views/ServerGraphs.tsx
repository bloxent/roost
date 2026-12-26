import type { ViewProps } from '@pterodactyl/sdk/theme';
import { useSeen } from '../shell/seen';

/** The panel's own charts, whatever they look like. They only wait with new readings while nobody can see them, see seen.ts. */
export default function ServerGraphs({ model, Default }: ViewProps<'server.graphs'>) {
    return <Default model={useSeen(model)} />;
}
