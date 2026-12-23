<?php

/**
 * Visuel d'une œuvre.
 *
 * Remplace les blocs `.dessin` factices des maquettes par une vraie balise
 * `<picture>` : AVIF, puis WebP, puis JPEG de repli, sur cinq largeurs.
 * L'ordre des sources compte — le navigateur retient la première qu'il comprend.
 *
 * `width` et `height` sont toujours présents et l'`aspect-ratio` est posé :
 * c'est ce qui tient l'objectif de CLS < 0,05 (02-front-public §7).
 *
 * La construction des `srcset` a lieu ICI et non dans `Media` : elle a besoin du
 * générateur d'URL, donc du préfixe de chemin, et le domaine ne connaît aucune
 * I/O ni aucun service (src/CLAUDE.md).
 *
 * Avec `breakpoints` (retours du 2026-09-28, fiche œuvre) : une source par
 * point de rupture, en descripteurs de densité 1x/2x sur des dérivés à la
 * largeur EXACTE d'affichage (ImageBreakpoints) — sans `sizes`, le navigateur
 * affiche le fichier à sa taille native, sans le redimensionner : les points
 * du dessin restent nets.
 *
 * Sans média, la trame pointillée du design system occupe la place. Elle n'est
 * pas un pis-aller : c'est le motif du site, et elle rend le manque lisible.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 */

declare(strict_types=1);

use APress\Core\Media\Media;
use APress\Core\I18n\Locale;

$media = $data['media'] ?? null;
/** @var Locale $locale */
$locale = $data['locale'];
$sizes = is_string($data['sizes'] ?? null) ? $data['sizes'] : '(max-width: 900px) 100vw, 33vw';
$prioritaire = ($data['priority'] ?? false) === true;
$etiquette = is_string($data['label'] ?? null) ? $data['label'] : '';
/** @var list<array{0: int, 1: int}>|null $pointsDeRupture */
$pointsDeRupture = is_array($data['breakpoints'] ?? null) ? $data['breakpoints'] : null;
// Vignette d'œuvre nette (2026-09-30) : contexte de ThumbnailLayout.
$vignette = is_string($data['thumbnail'] ?? null) ? $data['thumbnail'] : null;
$zoomVignettes = is_int($data['vignetteZoom'] ?? null) ? $data['vignetteZoom'] : 100;
$types = ['webp' => 'image/webp', 'jpg' => 'image/jpeg'];

/**
 * @param Media $media
 */
$srcset = static function (Media $media, string $format) use ($url): string {
    $sources = [];

    foreach ($media->availableWidths() as $largeur) {
        $sources[] = $url->media($media->derivativeFilename($largeur, $format)) . ' ' . $largeur . 'w';
    }

    return implode(', ', $sources);
};

// Repli d'accessibilité : une image sans texte alternatif emprunte le libellé de
// l'œuvre plutôt que de rester muette pour les lecteurs d'écran et le partage.
$texteAlternatif = static function (Media $media) use ($locale, $etiquette): string {
    $alt = trim($media->alt($locale));

    return $alt !== '' ? $alt : $etiquette;
};

?>
<div class="dessin<?php if ($media instanceof Media) : ?> dessin--<?= attr($media->orientation()) ?><?php endif; ?>">
<?php if ($media instanceof Media) : ?>
  <picture>
    <?php if ($pointsDeRupture !== null || $vignette !== null) : ?>
        <?php $sourcesExactes = $vignette !== null
            ? APress\Galerie\Domain\ThumbnailLayout::sources($media->width, $media->height, $vignette, $zoomVignettes)
            : APress\Core\Media\ImageBreakpoints::sources($media, $pointsDeRupture ?? []); ?>
      <?php foreach ($sourcesExactes as $source) : ?>
        <?php foreach ($types as $format => $type) : ?>
    <source<?php if ($source['media'] !== null) : ?> media="<?= attr($source['media']) ?>"<?php endif; ?> type="<?= attr($type) ?>" srcset="<?= attr(implode(', ', array_map(
        static fn (array $c): string => $url->media($media->derivativeFilename($c[0], $format)) . ' ' . $c[1],
        $source['candidates'],
    ))) ?>">
        <?php endforeach; ?>
      <?php endforeach; ?>
    <img
      src="<?= attr($url->media($media->derivativeFilename($media->defaultWidth(), 'jpg'))) ?>"
    <?php else : ?>
    <source type="image/webp" srcset="<?= attr($srcset($media, 'webp')) ?>" sizes="<?= attr($sizes) ?>">
    <img
      src="<?= attr($url->media($media->derivativeFilename($media->defaultWidth(), 'jpg'))) ?>"
      srcset="<?= attr($srcset($media, 'jpg')) ?>"
      sizes="<?= attr($sizes) ?>"
    <?php endif; ?>
      width="<?= attr($media->width) ?>"
      height="<?= attr($media->height) ?>"
      alt="<?= attr($texteAlternatif($media)) ?>"
      class="<?= attr($media->focalClasses()) ?>"
      decoding="async"
      <?php if ($prioritaire) : ?>fetchpriority="high"<?php else : ?>loading="lazy"<?php endif; ?>
    >
  </picture>
<?php else : ?>
  <span><?= e($etiquette) ?></span>
<?php endif; ?>
</div>
