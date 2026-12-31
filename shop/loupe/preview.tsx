// The words first: many texts of Loupe are read while its files start.
import { ready } from '../../src/lang';

void ready.then(() => import('./preview-page'));
