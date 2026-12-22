/**
 * Formulaire d'œuvre : confort propre à la galerie et à la boutique.
 *
 * Tout le reste — onglets de langue, compositeurs, tri, enregistrement
 * automatique — vient du cœur A-Press (apress/bureau.js).
 */

import '../apress/bureau.js';

/* ------------------------------------------- séries de la galerie choisie */

/**
 * Formulaire d'œuvre (retour client du 2026-09-29) : toutes les séries sont
 * servies, groupées par galerie. Ici, seules celles de la galerie choisie
 * restent proposées ; une série devenue étrangère est désélectionnée. Sans
 * JavaScript, le serveur refuse une série d'une autre galerie.
 */
function filtrerSeries(galerie, serie) {
  const appliquer = () => {
    serie.querySelectorAll('optgroup[data-galerie]').forEach((groupe) => {
      const visible = groupe.dataset.galerie === galerie.value;
      groupe.hidden = !visible;
      groupe.disabled = !visible;
    });
    const choisie = serie.selectedOptions[0];
    if (choisie && choisie.parentElement && choisie.parentElement.disabled) serie.value = '';
  };
  galerie.addEventListener('change', appliquer);
  appliquer();
}

const galerieOeuvre = document.getElementById('rubrique');
const serieOeuvre = document.getElementById('serie');
if (galerieOeuvre && serieOeuvre) filtrerSeries(galerieOeuvre, serieOeuvre);

/* ------------------------------------------------------- port sur devis */

/**
 * Formulaire d'œuvre (2026-10-26) : « Port sur devis » coché, le poids n'est
 * pas demandé et disparaît ; décoché, il revient. Sans JavaScript, le champ
 * reste visible et le serveur ignore le poids d'une œuvre au port sur devis.
 */
function masquerLePoidsSurDevis(caseDevis) {
  const poids = caseDevis.form ? caseDevis.form.querySelector('[data-poids]') : null;
  if (!poids) return;
  const appliquer = () => {
    poids.hidden = caseDevis.checked;
  };
  caseDevis.addEventListener('change', appliquer);
  appliquer();
}

document.querySelectorAll('[data-port-sur-devis]').forEach(masquerLePoidsSurDevis);

/* ------------------------------------------------------------ technique */

/**
 * Formulaire d'œuvre (2026-10-26) : le champ « Autre technique » n'apparaît
 * que pour ce choix. Sans JavaScript, il reste visible ; le serveur ne le lit
 * que si « Autre technique… » est choisi.
 */
function montrerAutreTechnique(liste) {
  const autre = liste.form ? liste.form.querySelector('[data-technique-autre]') : null;
  if (!autre) return;
  const appliquer = () => {
    autre.hidden = liste.value !== 'autre';
  };
  liste.addEventListener('change', appliquer);
  appliquer();
}

const listeTechniques = document.getElementById('technique');
if (listeTechniques && listeTechniques.tagName === 'SELECT') montrerAutreTechnique(listeTechniques);

/* ---------------------------------------------------------------- stock */

/**
 * Formulaire d'œuvre (2026-10-27) : le nombre d'exemplaires n'apparaît que pour
 * « Quantité en stock ». Sans JavaScript, il reste visible ; le serveur ne le
 * lit qu'en quantité.
 */
function montrerQuantiteEnStock(liste) {
  const quantite = liste.form ? liste.form.querySelector('[data-stock-quantite]') : null;
  if (!quantite) return;
  const appliquer = () => {
    quantite.hidden = liste.value !== 'quantity';
  };
  liste.addEventListener('change', appliquer);
  appliquer();
}

const listeStock = document.getElementById('stock_mode');
if (listeStock) montrerQuantiteEnStock(listeStock);
