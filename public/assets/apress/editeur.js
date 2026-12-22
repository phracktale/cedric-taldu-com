/**
 * Éditeur de composition : une palette illustrée et un arbre de blocs.
 *
 * Amélioration progressive : le champ `[data-block-editor]` est un <textarea>
 * portant le JSON (gabarit admin/composition/editeur). Ce module le masque et le
 * resynchronise à chaque changement ; c'est lui, jamais le DOM, qui est posté.
 *
 * Tout élément se pose autant de fois qu'on veut, dans toute zone : la racine,
 * une section, chaque colonne. Seules les sections liées à un champ de la page
 * (titre, contenu, formulaire…) sont uniques, et grisées une fois posées.
 *
 * Au clavier et au tactile, où le glisser-déposer n'existe pas : « Ajouter ici »
 * choisit la zone, la palette y ajoute, ↑ ↓ ✕ font le reste.
 *
 * Zéro dépendance, zéro innerHTML : createElement + textContent (CSP stricte).
 */

/** Niveaux de structure imbriqués ; même valeur que BlockSanitizer::MAX_DEPTH. */
const NIVEAUX_MAX = 3;
const SECTION = 'field:';
const BIBLIOTHEQUE = 'library';
const SVG = 'http://www.w3.org/2000/svg';

export function monterEditeursDeBlocs(racine = document) {
  racine.querySelectorAll('[data-block-editor]').forEach(monter);
}

function monter(textarea) {
  const catalogue = lire(textarea.dataset.catalog, {});
  const categories = lire(textarea.dataset.categories, {});
  const modeles = lire(textarea.dataset.presets, {});
  const sections = lire(textarea.dataset.sections, []);
  const bibliotheque = lire(textarea.dataset.library, []);

  const contenu = lire(textarea.value, []);
  const blocs = Array.isArray(contenu) ? contenu : [];

  let cible = blocs; // zone où la palette ajoute
  let glisse = null; // { creer } depuis la palette, ou { noeud, liste } déplacé
  const ouverts = new WeakSet(); // blocs dont les réglages sont dépliés
  let focus = null; // { noeud, action } à rétablir après un redessin

  textarea.hidden = true;
  const racine = element('div', 'ed');
  const palette = element('aside', 'ed-palette');
  palette.setAttribute('aria-label', 'Éléments à ajouter');
  const plan = element('div', 'ed-plan');
  const avis = element('p', 'ed-avis');
  avis.setAttribute('role', 'status');
  const cadre = element('div', 'ed-cadre');
  cadre.append(palette, plan);
  racine.append(cadre, avis);
  textarea.insertAdjacentElement('afterend', racine);

  /* ------------------------------------------------------------- écriture */

  const ecrire = () => { textarea.value = JSON.stringify(blocs); };
  // Un changement de structure ou d'image prévient l'enregistrement automatique ;
  // les champs de texte le font en perdant le focus. Rien au montage.
  let pret = false;
  const signaler = () => { if (pret) textarea.dispatchEvent(new Event('change', { bubbles: true })); };

  const redessiner = () => {
    plan.replaceChildren(vueZone(blocs, 0, 'Composition'));
    ecrire();
    majPalette();
    if (focus) {
      plan.querySelector('[data-ed-focus]')?.focus();
      focus = null;
    }
  };
  const changer = (message = '') => { avis.textContent = message; redessiner(); signaler(); };

  /* -------------------------------------------------------------- lecture */

  /** Définition d'un nœud : libellé, vignette, réglages, zones. */
  function definir(noeud) {
    const type = String(noeud.type);

    if (type.startsWith(SECTION)) {
      const section = sections.find((s) => SECTION + s.nom === type);
      return { label: section?.libelle ?? type, illustration: section?.illustration, fixe: section?.obligatoire === true };
    }
    if (type === BIBLIOTHEQUE) {
      const bloc = bibliotheque.find((b) => String(b.id) === String(noeud.props?.ref));
      return bloc
        ? { label: bloc.nom, image: bloc.image, illustration: 'ill-bloc', url: bloc.url }
        : { label: 'Bloc supprimé de la bibliothèque', illustration: 'ill-bloc' };
    }

    return catalogue[type] ?? { label: type };
  }

  /** Type de cellule d'une structure (« column » dans « columns »), ou undefined. */
  const celluleDe = (type) => Object.keys(catalogue).find((nom) => catalogue[nom].parent === type);

  const parcourir = (noeuds, visiter) => noeuds.forEach((noeud) => {
    visiter(noeud);
    parcourir(noeud.children ?? [], visiter);
  });

  const posees = (noeuds) => {
    const types = new Set();
    parcourir(noeuds, (n) => { if (String(n.type).startsWith(SECTION)) types.add(n.type); });
    return types;
  };

  /** Niveaux de structure d'un nœud ; une cellule n'en est pas un. */
  function niveaux(noeud) {
    const enfants = Math.max(0, ...(noeud.children ?? []).map(niveaux));
    const def = catalogue[noeud.type];
    return def?.allowChildren && !def.parent ? enfants + 1 : enfants;
  }

  function profondeur(liste, dans = blocs, niveau = 0) {
    if (dans === liste) return niveau;
    for (const noeud of dans) {
      if (!Array.isArray(noeud.children)) continue;
      const trouve = profondeur(liste, noeud.children, catalogue[noeud.type]?.parent ? niveau : niveau + 1);
      if (trouve >= 0) return trouve;
    }
    return -1;
  }

  /* ----------------------------------------------------------- opérations */

  /** Pose des nœuds neufs dans une zone ; faux, avec la raison, si c'est refusé. */
  function poser(noeuds, liste, position = liste.length) {
    const niveau = profondeur(liste);
    if (niveau + Math.max(0, ...noeuds.map(niveaux)) > NIVEAUX_MAX) {
      avis.textContent = `Pas plus de ${NIVEAUX_MAX} structures l’une dans l’autre.`;
      return false;
    }
    liste.splice(position, 0, ...noeuds);
    return true;
  }

  function ajouter(creer, liste, position) {
    const noeuds = creer();
    if (!poser(noeuds, liste, position)) return;
    noeuds.forEach((noeud) => ouverts.add(noeud));
    changer(`Ajouté : ${noeuds.map((n) => definir(n).label).join(', ')}.`);
  }

  function deplacer(noeud, depuis, vers, position) {
    const index = depuis.indexOf(noeud);
    if (index < 0) return;
    depuis.splice(index, 1);
    const rang = depuis === vers && index < position ? position - 1 : position;
    if (!poser([noeud], vers, rang)) {
      depuis.splice(index, 0, noeud);
      return;
    }
    if (depuis === vers && rang === index) return;
    changer();
  }

  function retirer(noeud, liste) {
    let retenue = null;
    parcourir([noeud], (n) => { if (definir(n).fixe) retenue = definir(n).label; });
    if (retenue !== null) {
      avis.textContent = `« ${retenue} » est obligatoire : sortez cette section avant de retirer la structure.`;
      return;
    }
    liste.splice(liste.indexOf(noeud), 1);
    if (profondeur(cible) < 0) cible = blocs;
    changer(`Retiré : ${definir(noeud).label}.`);
  }

  /** Bloc neuf, réglages à leur défaut. */
  function nouveauBloc(type) {
    const def = catalogue[type] ?? {};
    const props = {};
    Object.entries(def.schema ?? {}).forEach(([cle, schema]) => { props[cle] = schema.default != null ? String(schema.default) : ''; });
    const bloc = { id: identifiant(), type, version: 1, props };
    if (def.allowChildren) bloc.children = [];
    return bloc;
  }

  /** Copie d'un modèle : identifiants neufs, réglages manquants à leur défaut. */
  function instancier(modele) {
    const bloc = nouveauBloc(modele.type);
    Object.assign(bloc.props, modele.props ?? {});
    if (Array.isArray(modele.children)) bloc.children = modele.children.map(instancier);
    return bloc;
  }

  /**
   * Autant de cellules que de colonnes réglées. Un contenu d'avant les cellules
   * (blocs posés directement) est rangé, un par cellule. Une cellule en trop
   * n'est retirée que vide.
   */
  function ajusterCellules(noeud, cellule) {
    noeud.children = (noeud.children ?? []).map((enfant) => {
      if (enfant.type === cellule) return enfant;
      const boite = nouveauBloc(cellule);
      boite.children = [enfant];
      return boite;
    });
    const voulues = Number(noeud.props?.count) || 2;
    while (noeud.children.length < voulues) noeud.children.push(nouveauBloc(cellule));
    while (noeud.children.length > voulues && !(noeud.children.at(-1).children ?? []).length) noeud.children.pop();
  }

  /* -------------------------------------------------------------- palette */

  const tuiles = [];

  function monterPalette() {
    const groupes = [];
    if (sections.length > 0) {
      groupes.push(['Sections', sections.map((s) => ({
        libelle: s.libelle, illustration: s.illustration, unique: SECTION + s.nom, creer: () => [{ type: SECTION + s.nom }],
      }))]);
    }
    Object.entries(categories).forEach(([categorie, libelle]) => {
      groupes.push([libelle, Object.entries(catalogue)
        .filter(([, def]) => def.category === categorie && !def.parent)
        .map(([type, def]) => ({ libelle: def.label, illustration: def.illustration, creer: () => [nouveauBloc(type)] }))]);
    });
    groupes.push(['Modèles prêts à remplir', Object.values(modeles).map((m) => ({
      libelle: m.label, illustration: m.illustration, creer: () => m.blocks.map(instancier),
    }))]);
    groupes.push(['Bibliothèque', bibliotheque.map((b) => ({
      libelle: b.nom, illustration: 'ill-bloc', image: b.image, creer: () => [{ type: BIBLIOTHEQUE, props: { ref: String(b.id) } }],
    }))]);

    groupes.filter(([, elements]) => elements.length > 0).forEach(([titre, elements]) => {
      const groupe = element('section', 'ed-groupe');
      const liste = element('div', 'ed-tuiles');
      groupe.append(element('h3', '', titre), liste);
      elements.forEach((source) => {
        const tuile = bouton('', `Ajouter « ${source.libelle} »`, () => ajouter(source.creer, cible), 'ed-tuile');
        tuile.append(vignette(source), element('span', '', source.libelle));
        tuile.addEventListener('dragstart', (e) => prendre(e, { creer: source.creer }));
        tuile.addEventListener('dragend', lacher);
        tuiles.push([tuile, source.unique]);
        liste.append(tuile);
      });
      palette.append(groupe);
    });
  }

  function majPalette() {
    const dejaPosees = posees(blocs);
    tuiles.forEach(([tuile, unique]) => {
      tuile.disabled = unique !== undefined && dejaPosees.has(unique);
      tuile.draggable = !tuile.disabled;
    });
  }

  /* ------------------------------------------------------- glisser-déposer */

  function prendre(e, quoi) {
    e.stopPropagation();
    glisse = quoi;
    e.dataTransfer.effectAllowed = quoi.creer ? 'copy' : 'move';
    e.dataTransfer.setData('text/plain', '');
    racine.classList.add('ed--glisse');
  }

  function lacher() {
    glisse = null;
    racine.classList.remove('ed--glisse');
    plan.querySelectorAll('.ed-zone--survol').forEach((z) => z.classList.remove('ed-zone--survol'));
    repere.remove();
  }

  const repere = element('div', 'ed-repere');

  function brancherZone(zone, liste) {
    const permis = () => glisse && !(glisse.carte && glisse.carte.contains(zone));
    const cartes = () => [...zone.querySelectorAll(':scope > .ed-bloc')];
    const suivante = (y) => cartes().find((c) => { const r = c.getBoundingClientRect(); return y < r.top + r.height / 2; });

    zone.addEventListener('dragover', (e) => {
      if (!glisse) return;
      e.stopPropagation();
      if (!permis()) return;
      e.preventDefault();
      plan.querySelectorAll('.ed-zone--survol').forEach((z) => { if (z !== zone) z.classList.remove('ed-zone--survol'); });
      zone.classList.add('ed-zone--survol');
      const avant = suivante(e.clientY) ?? zone.querySelector(':scope > .ed-pied');
      if (repere.nextElementSibling !== avant || repere.parentElement !== zone) zone.insertBefore(repere, avant);
    });
    zone.addEventListener('drop', (e) => {
      if (!glisse) return;
      e.stopPropagation();
      e.preventDefault();
      if (!permis()) { lacher(); return; }
      const apres = suivante(e.clientY);
      const position = apres ? cartes().indexOf(apres) : liste.length;
      const quoi = glisse;
      lacher();
      if (quoi.creer) ajouter(quoi.creer, liste, position);
      else deplacer(quoi.noeud, quoi.liste, liste, position);
    });
  }

  /* ----------------------------------------------------------------- plan */

  function vueZone(liste, niveau, nom) {
    const zone = element('div', 'ed-zone');
    zone.setAttribute('role', 'group');
    zone.setAttribute('aria-label', nom);

    liste.forEach((noeud, index) => zone.append(vueBloc(noeud, liste, index, niveau)));

    const pied = element('div', 'ed-pied');
    if (liste.length === 0) pied.append(element('span', 'ed-vide', 'Déposez un élément ici'));
    const active = liste === cible;
    const choisir = bouton(active ? 'La palette ajoute ici' : 'Ajouter ici', `${nom} : y ajouter les éléments de la palette`, () => {
      cible = liste;
      focus = { liste };
      avis.textContent = '';
      redessiner();
    }, 'ed-ici');
    choisir.setAttribute('aria-pressed', String(active));
    if (focus?.liste === liste) choisir.dataset.edFocus = '';
    pied.append(choisir);
    zone.append(pied);
    zone.classList.toggle('ed-zone--cible', active);
    brancherZone(zone, liste);

    return zone;
  }

  function vueBloc(noeud, liste, index, niveau) {
    const def = definir(noeud);
    const carte = element('div', 'ed-bloc');
    const entete = element('div', 'ed-entete');
    entete.draggable = true;
    entete.addEventListener('dragstart', (e) => { prendre(e, { noeud, liste, carte }); carte.classList.add('ed-bloc--glisse'); });
    entete.addEventListener('dragend', () => { carte.classList.remove('ed-bloc--glisse'); lacher(); });

    const poignee = element('span', 'ed-poignee', '⠿');
    poignee.setAttribute('aria-hidden', 'true');
    const nom = element('span', 'ed-nom', def.label);
    const extrait = resumer(noeud, def);
    if (extrait) nom.append(element('small', '', extrait));
    entete.append(poignee, vignette(def), nom);
    if (def.fixe) entete.append(element('span', 'ed-note', 'obligatoire'));
    if (def.url) {
      const lien = element('a', 'ed-lien', 'Modifier le contenu');
      lien.href = def.url;
      entete.append(lien);
    }

    const outil = (texte, action, faire, inactif = false) => {
      const b = bouton(texte, `${action} « ${def.label} »`, faire, 'ed-outil');
      b.disabled = inactif;
      if (focus?.noeud === noeud && focus.action === action) b.dataset.edFocus = '';
      entete.append(b);
      return b;
    };
    const bouger = (action, sens) => {
      const versLeBout = index + sens === 0 || index + sens === liste.length - 1;
      // Au bout de la liste, ce bouton devient inactif : le focus passe à l'autre.
      focus = { noeud, action: versLeBout && liste.length > 1 ? (sens < 0 ? 'Descendre' : 'Monter') : action };
      [liste[index], liste[index + sens]] = [liste[index + sens], liste[index]];
      changer();
    };

    const reglages = Object.entries(def.schema ?? {});
    const corps = element('div', 'ed-reglages');
    if (reglages.length > 0) {
      const cellule = celluleDe(noeud.type);
      noeud.props = noeud.props && !Array.isArray(noeud.props) ? noeud.props : {};
      reglages.forEach(([cle, schema]) => corps.append(champ(noeud, cle, schema, cellule !== undefined)));
      corps.hidden = !ouverts.has(noeud);
      const ouvrir = outil('Réglages', 'Réglages de', () => {
        corps.hidden = !corps.hidden;
        ouvrir.setAttribute('aria-expanded', String(!corps.hidden));
        if (corps.hidden) ouverts.delete(noeud); else ouverts.add(noeud);
      });
      ouvrir.setAttribute('aria-expanded', String(!corps.hidden));
    }
    outil('↑', 'Monter', () => bouger('Monter', -1), index === 0);
    outil('↓', 'Descendre', () => bouger('Descendre', 1), index === liste.length - 1);
    if (!def.fixe) outil('✕', 'Retirer', () => retirer(noeud, liste));
    carte.append(entete);
    if (reglages.length > 0) carte.append(corps);

    if (def.allowChildren) carte.append(vueInterieur(noeud, def, niveau));

    return carte;
  }

  function vueInterieur(noeud, def, niveau) {
    if (!Array.isArray(noeud.children)) noeud.children = [];
    const cellule = celluleDe(noeud.type);
    if (cellule === undefined) {
      const interieur = element('div', 'ed-interieur');
      interieur.append(vueZone(noeud.children, niveau + 1, `Intérieur de « ${def.label} »`));
      return interieur;
    }

    ajusterCellules(noeud, cellule);
    const grille = element('div', `ed-interieur ed-cellules ed-cellules--${Math.min(4, Number(noeud.props?.count) || 2)}`);
    noeud.children.forEach((boite, i) => {
      if (!Array.isArray(boite.children)) boite.children = [];
      grille.append(vueZone(boite.children, niveau + 1, `${catalogue[cellule].label} ${i + 1}`));
    });
    return grille;
  }

  /** Début du premier texte saisi : distingue deux blocs du même type. */
  function resumer(noeud, def) {
    const cle = Object.keys(def.schema ?? {}).find((c) => ['string', 'richtext'].includes(def.schema[c].type) && noeud.props?.[c]);
    if (!cle) return '';
    const texte = new DOMParser().parseFromString(String(noeud.props[cle]), 'text/html').body.textContent.trim();
    return texte.length > 48 ? `${texte.slice(0, 47)}…` : texte;
  }

  /* ------------------------------------------------------------- réglages */

  function champ(noeud, cle, schema, structurant) {
    const enveloppe = element('label', 'ed-champ');
    enveloppe.append(element('span', '', schema.label || cle));

    if (schema.type === 'media') {
      enveloppe.append(choixMedia(noeud, cle));
      return enveloppe;
    }

    let entree;
    if (schema.type === 'select') {
      entree = element('select');
      (schema.options ?? []).forEach((option) => {
        const o = element('option', '', schema.labels?.[option] ?? option);
        o.value = option;
        entree.append(o);
      });
    } else if (schema.type === 'richtext') {
      entree = element('textarea');
      entree.rows = 4;
    } else {
      entree = element('input');
      entree.type = 'text';
    }

    entree.value = noeud.props[cle] != null ? String(noeud.props[cle]) : '';
    // Frappe : la donnée suit SANS redessiner, le focus reste en place.
    entree.addEventListener('input', () => { noeud.props[cle] = entree.value; ecrire(); });
    // Le nombre de colonnes change les zones affichées.
    if (structurant && cle === 'count') {
      entree.addEventListener('change', (e) => { e.stopPropagation(); noeud.props[cle] = entree.value; changer(); });
    }
    enveloppe.append(entree);

    return enveloppe;
  }

  /** Image de la médiathèque : son numéro, ou un choix dans une grille de vignettes. */
  function choixMedia(noeud, cle) {
    const source = textarea.dataset.mediaPicker ?? '';
    const bloc = element('div', 'eb-media');
    const entree = element('input');
    entree.type = 'number';
    entree.min = '1';
    entree.value = noeud.props[cle] != null ? String(noeud.props[cle]) : '';
    entree.setAttribute('aria-label', 'Numéro de l’image');
    const apercu = element('img', 'eb-media-apercu');
    apercu.alt = '';
    apercu.hidden = true;

    entree.addEventListener('input', () => { noeud.props[cle] = entree.value; apercu.hidden = true; ecrire(); });
    bloc.append(entree, apercu);
    if (!source) return bloc;

    const grille = element('div', 'eb-media-grille');
    grille.hidden = true;
    const montrer = async () => {
      grille.hidden = !grille.hidden;
      if (grille.hidden || grille.childElementCount > 0) return;

      try {
        const reponse = await fetch(source, { headers: { Accept: 'application/json' } });
        const images = reponse.ok ? ((await reponse.json()).medias ?? []) : [];
        images.forEach((image) => {
          const choix = bouton('', image.label, () => {
            entree.value = String(image.id);
            noeud.props[cle] = String(image.id);
            apercu.src = image.thumb;
            apercu.hidden = false;
            grille.hidden = true;
            ecrire();
            signaler();
          }, 'eb-media-choix');
          choix.title = image.label;
          const miniature = element('img');
          miniature.src = image.thumb;
          miniature.alt = '';
          miniature.loading = 'lazy';
          choix.append(miniature);
          grille.append(choix);
        });
        if (images.length === 0) grille.textContent = 'Aucune image dans la médiathèque.';
      } catch {
        grille.textContent = 'La médiathèque n’a pas pu être chargée.';
      }
    };
    bloc.append(bouton('Choisir une image', 'Choisir une image de la médiathèque', montrer, 'ed-outil'), grille);

    return bloc;
  }

  monterPalette();
  redessiner();
  pret = true;
}

/* --------------------------------------------------------------- outillage */

/** JSON tolérant : un champ vide ou malformé donne la valeur de repli. */
function lire(json, repli) {
  try {
    return (json ?? '').trim() === '' ? repli : (JSON.parse(json) ?? repli);
  } catch {
    return repli;
  }
}

function identifiant() {
  return globalThis.crypto?.randomUUID?.() ?? 'b' + Math.random().toString(36).slice(2, 10);
}

function element(balise, classe = '', texte = '') {
  const e = document.createElement(balise);
  if (classe) e.className = classe;
  if (texte) e.textContent = texte;
  return e;
}

function bouton(texte, aria, action, classe) {
  const b = element('button', classe, texte);
  b.type = 'button';
  b.setAttribute('aria-label', aria);
  b.addEventListener('click', action);
  return b;
}

/** Illustration téléversée, ou dessin de la planche (admin/composition/illustrations). */
function vignette({ image, illustration }) {
  if (image) {
    const img = element('img', 'ed-vignette');
    img.src = image;
    img.alt = '';
    img.loading = 'lazy';
    img.draggable = false;
    return img;
  }
  const svg = document.createElementNS(SVG, 'svg');
  svg.setAttribute('class', 'ed-vignette');
  svg.setAttribute('viewBox', '0 0 48 32');
  svg.setAttribute('aria-hidden', 'true');
  const use = document.createElementNS(SVG, 'use');
  use.setAttribute('href', `#${illustration || 'ill-bloc'}`);
  svg.append(use);
  return svg;
}
