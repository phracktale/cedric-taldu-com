/**
 * Script public de la boutique : ajout au panier et tunnel de commande.
 *
 * Chargé dans le thème neutre par Hooks::addPublicScript. Un thème qui a son
 * propre point d'entrée importe cart.js et checkout.js directement.
 */

import { initCart } from './cart.js';
import { initCheckout } from './checkout.js';

initCart();
initCheckout();
