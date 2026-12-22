/**
 * Recadrage d'une image de la médiathèque (04-back-office §7).
 *
 * C'est une amélioration au sens du §12 : tracer une zone à la souris exige du
 * JavaScript, et le point focal reste le moyen de cadrer sans lui. Le panneau
 * est donc servi masqué et n'apparaît qu'ici.
 *
 * Aucun pixel n'est envoyé au serveur : la zone part en FRACTIONS (0..1) de
 * l'image, et c'est le serveur seul qui la convertit contre les dimensions
 * réelles de l'original (autorité serveur). Les positions de la zone sont posées
 * via element.style — jamais en attribut inline, la CSP l'interdit.
 */
function activerRecadrage(section) {
  const image = document.querySelector('[data-cropper-image]');
  const form = section.querySelector('[data-cropper-form]');
  if (!image || !form) return;

  const champs = {
    x: form.querySelector('[data-cropper-input="x"]'),
    y: form.querySelector('[data-cropper-input="y"]'),
    w: form.querySelector('[data-cropper-input="w"]'),
    h: form.querySelector('[data-cropper-input="h"]'),
  };
  const valider = form.querySelector('[data-cropper-submit]');
  const annuler = form.querySelector('[data-cropper-reset]');
  if (!champs.x || !champs.y || !champs.w || !champs.h || !valider) return;

  // On encadre l'image pour pouvoir superposer la zone tracée.
  const cadre = document.createElement('div');
  cadre.className = 'recadrage-cadre';
  image.parentNode.insertBefore(cadre, image);
  cadre.appendChild(image);

  const zone = document.createElement('div');
  zone.className = 'recadrage-zone';
  zone.hidden = true;
  cadre.appendChild(zone);

  section.hidden = false;

  let depart = null;

  const point = (evenement) => {
    const rect = image.getBoundingClientRect();
    return {
      x: Math.min(Math.max(evenement.clientX - rect.left, 0), rect.width),
      y: Math.min(Math.max(evenement.clientY - rect.top, 0), rect.height),
      largeur: rect.width,
      hauteur: rect.height,
    };
  };

  const dessiner = (a, b) => {
    const rectangle = {
      gauche: Math.min(a.x, b.x),
      haut: Math.min(a.y, b.y),
      largeur: Math.abs(a.x - b.x),
      hauteur: Math.abs(a.y - b.y),
      cadreLargeur: a.largeur,
      cadreHauteur: a.hauteur,
    };
    zone.hidden = false;
    zone.style.left = `${rectangle.gauche}px`;
    zone.style.top = `${rectangle.haut}px`;
    zone.style.width = `${rectangle.largeur}px`;
    zone.style.height = `${rectangle.hauteur}px`;
    return rectangle;
  };

  const enregistrer = (r) => {
    // Un simple clic n'est pas une zone : sous quelques pixels, on ignore.
    if (r.largeur < 4 || r.hauteur < 4) return false;
    champs.x.value = (r.gauche / r.cadreLargeur).toFixed(5);
    champs.y.value = (r.haut / r.cadreHauteur).toFixed(5);
    champs.w.value = (r.largeur / r.cadreLargeur).toFixed(5);
    champs.h.value = (r.hauteur / r.cadreHauteur).toFixed(5);
    return true;
  };

  const reinitialiser = () => {
    zone.hidden = true;
    valider.disabled = true;
    ['x', 'y', 'w', 'h'].forEach((clef) => {
      champs[clef].value = '';
    });
  };

  cadre.addEventListener('pointerdown', (evenement) => {
    evenement.preventDefault();
    cadre.setPointerCapture(evenement.pointerId);
    depart = point(evenement);
    zone.hidden = true;
    valider.disabled = true;
  });

  cadre.addEventListener('pointermove', (evenement) => {
    if (depart) dessiner(depart, point(evenement));
  });

  cadre.addEventListener('pointerup', (evenement) => {
    if (!depart) return;
    const rectangle = dessiner(depart, point(evenement));
    depart = null;
    valider.disabled = !enregistrer(rectangle);
    if (valider.disabled) zone.hidden = true;
  });

  if (annuler) annuler.addEventListener('click', reinitialiser);
}

export function monterRecadrage(racine) {
  racine.querySelectorAll('[data-cropper]').forEach(activerRecadrage);
}
