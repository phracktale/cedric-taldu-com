/**
 * État du visiteur sur une page statique (retours du 2026-09-25, point 7).
 *
 * Une page générée est la même pour tous : elle ne porte ni jeton CSRF ni
 * donnée du visiteur. Ce module lit /api/etat, remplit les champs `_token` et
 * annonce l'état reçu par l'événement `apress:etat`.
 */

export async function initEtat(base) {
  if (!('static' in document.body.dataset) || typeof window.fetch !== 'function') {
    return;
  }

  try {
    const reponse = await fetch(`${base.replace(/\/$/, '')}/api/etat`, {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { Accept: 'application/json' },
    });
    if (!reponse.ok) {
      return;
    }

    const etat = await reponse.json();

    if (typeof etat.token === 'string') {
      document.querySelectorAll('input[name="_token"]').forEach((champ) => {
        champ.value = etat.token;
      });
    }

    // Le reste (panier…) appartient aux extensions et au thème, qui l'écoutent.
    document.dispatchEvent(new CustomEvent('apress:etat', { detail: etat }));
  } catch (erreur) {
    // Réseau coupé : la page reste lisible, un envoi demandera de recharger.
  }
}
