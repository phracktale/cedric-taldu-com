/**
 * Point d'entrée du JavaScript public.
 *
 * Modules ES natifs, aucune étape de build, aucune dépendance (CLAUDE.md).
 * Tout ce qui suit est une AMÉLIORATION : le site est entièrement utilisable
 * sans JavaScript, y compris la navigation, les filtres de série et l'accès aux
 * visuels en pleine taille.
 *
 * Le préfixe de chemin n'est jamais deviné : il est transmis une fois par
 * `<body data-base="…">` et lu ici (09-environnements §3.5).
 */

// ?v= : renouvelle une fois les modules mis en cache « immutable » avant le
// 2026-10-29 ; ils sont depuis revalidés à chaque chargement (public/.htaccess).
import { initNav } from '../apress/nav.js';
import { initPrefetch } from '../apress/prefetch.js';
import { initZoom } from './zoom.js?v=20261029';
import { initCart } from '../apress/boutique/cart.js';
import { initCheckout } from '../apress/boutique/checkout.js';
import { initEtat } from '../apress/etat.js';
import { initCarte } from '../apress/carte.js';
import { initSeries } from './series.js?v=20261029';

const base = document.body.dataset.base ?? '/';

initNav();
initPrefetch(base);
initZoom();
initCart();
initCheckout();
initEtat(base);
initCarte();
initSeries();
