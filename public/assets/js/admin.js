/**
 * Améliorations du back-office.
 *
 * 04-back-office §12 : « Fonctionne sans JavaScript pour toutes les opérations
 * critiques : le glisser-déposer, le brouillon automatique et le téléversement
 * multiple sont des améliorations. »
 *
 * Ce module ne fait donc qu'ajouter du confort par-dessus une interface qui
 * marche déjà : onglets de langue, confirmation avant abandon, avertissement
 * avant suppression. Rien de ce qu'il fait n'est nécessaire pour saisir une
 * œuvre.
 *
 * Module ES sans étape de construction, chargé avec le nonce de la CSP.
 */

// ?v= : renouvelle une fois les modules mis en cache « immutable » avant le
// 2026-10-29 ; ils sont depuis revalidés à chaque chargement (public/.htaccess).
import { monterEditeursDeBlocs } from '../apress/editeur.js?v=20261222';
import { monterRecadrage } from '../apress/recadrage.js?v=20261222';
import { monterMenuAdmin } from './admin-menu.js?v=20261029';
import { monterCompositeurs } from './composer.js?v=20261222';
import { monterBarreGeneration } from './admin-generation.js?v=20261029';
import { monterTris } from './admin-tri.js?v=20261029';
import { monterEnregistrementAutomatique } from './autosave.js?v=20261222';

/* ------------------------------------------------------------- onglets FR/EN */

/**
 * Les panneaux de langue sont tous visibles dans le HTML servi : sans ce
 * module, l'artiste saisit le français puis l'anglais en faisant défiler. Le
 * repliement n'a lieu qu'une fois le module chargé.
 */
function activerOnglets(groupe) {
  const panneaux = Array.from(groupe.querySelectorAll('.panneau-langue'));
  if (panneaux.length < 2) return;

  const barre = document.createElement('div');
  barre.className = 'onglets';
  barre.setAttribute('role', 'tablist');

  const montrer = (actif) => {
    panneaux.forEach((panneau) => {
      panneau.hidden = panneau !== actif;
    });
    Array.from(barre.children).forEach((bouton) => {
      bouton.setAttribute('aria-selected', String(bouton.dataset.cible === actif.dataset.langue));
    });
  };

  panneaux.forEach((panneau) => {
    const bouton = document.createElement('button');
    bouton.type = 'button';
    bouton.setAttribute('role', 'tab');
    bouton.dataset.cible = panneau.dataset.langue;
    bouton.textContent = panneau.dataset.libelle || panneau.dataset.langue;
    bouton.addEventListener('click', () => montrer(panneau));
    barre.appendChild(bouton);
  });

  groupe.classList.add('onglets-actifs');
  groupe.insertBefore(barre, panneaux[0]);
  montrer(panneaux[0]);
}

/* ------------------------------------------------- abandon d'un formulaire */

/**
 * Confirmation avant abandon d'un formulaire modifié (04-back-office §12).
 *
 * L'écoute porte sur `beforeunload` et non sur les clics : elle couvre aussi la
 * fermeture d'onglet et le bouton « précédent », qui sont les deux façons les
 * plus fréquentes de perdre une heure de saisie.
 */
function surveillerLesModifications(formulaire) {
  let modifie = false;

  formulaire.addEventListener('input', () => {
    modifie = true;
  });

  formulaire.addEventListener('submit', () => {
    modifie = false;
  });

  window.addEventListener('beforeunload', (evenement) => {
    if (!modifie) return;
    evenement.preventDefault();
    // Les navigateurs modernes ignorent le texte et affichent le leur.
    evenement.returnValue = '';
  });
}

/* ------------------------------------------------- type et template d'une page */

/** Ne montre que les templates du type choisi ; en changer revient au défaut. */
function accorderTemplates(type) {
  const liste = document.getElementById(type.dataset.typePage);
  const groupes = [...liste.querySelectorAll('optgroup')];

  const accorder = () => {
    groupes.forEach((groupe) => {
      groupe.hidden = groupe.dataset.type !== type.value;
      groupe.disabled = groupe.hidden;
    });
    if (liste.selectedOptions[0]?.closest('optgroup')?.disabled ?? true) liste.value = '';
  };

  type.addEventListener('change', accorder);
  accorder();
}

document.querySelectorAll('select[data-type-page]').forEach(accorderTemplates);

/* ------------------------------------------------- confirmation de suppression */

/**
 * 06-securite §3 : « Les actions destructrices du back-office demandent une
 * confirmation explicite, jamais par simple lien GET. » La confirmation
 * serveur existe déjà ; celle-ci évite simplement un aller-retour.
 */
function confirmerLesSuppressions(racine) {
  racine.querySelectorAll('form[data-confirmation]').forEach((formulaire) => {
    formulaire.addEventListener('submit', (evenement) => {
      if (!window.confirm(formulaire.dataset.confirmation)) {
        evenement.preventDefault();
      }
    });
  });
}

/* ----------------------------------------------------- slug depuis le titre */

/**
 * Propose un slug tant que le champ n'a pas été touché à la main.
 *
 * Le serveur reste seul maître : il régénère et dédoublonne de toute façon.
 * Ceci ne fait qu'éviter à l'artiste de le taper.
 */
function proposerLeSlug(titre, slug) {
  if (slug.value !== '') return;

  let touche = false;
  slug.addEventListener('input', () => {
    touche = true;
  });

  titre.addEventListener('input', () => {
    if (touche) return;
    slug.value = titre.value
      .normalize('NFD')
      .replace(/[̀-ͯ]/g, '')
      .replace(/œ/gi, 'oe')
      .replace(/æ/gi, 'ae')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  });
}

/* ------------------------------------------------------------- recadrage */

/* --------------------------------------------------------------- amorçage */

document.querySelectorAll('[data-onglets-langue]').forEach(activerOnglets);
// Un formulaire qui s'enregistre de lui-même (2026-10-29) a sa propre garde.
document.querySelectorAll('form[data-surveiller]:not([data-autosave])').forEach(surveillerLesModifications);
confirmerLesSuppressions(document);
monterRecadrage(document);
monterEditeursDeBlocs(document);
monterMenuAdmin(document);
monterCompositeurs(document);
monterBarreGeneration();
monterTris(document);

document.querySelectorAll('[data-slug-depuis]').forEach((slug) => {
  const titre = document.getElementById(slug.dataset.slugDepuis);
  if (titre) proposerLeSlug(titre, slug);
});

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

// Enregistrement automatique (2026-10-29), une fois les éditeurs montés.
monterEnregistrementAutomatique();
