/**
 * JavaScript du thème neutre. Tout est une amélioration : le site reste
 * entièrement utilisable sans lui.
 */

import { initNav } from './nav.js';
import { initPrefetch } from './prefetch.js';
import { initEtat } from './etat.js';
import { initCarte } from './carte.js';

const base = document.body.dataset.base ?? '/';

initNav();
initPrefetch(base);
initEtat(base);
initCarte();
