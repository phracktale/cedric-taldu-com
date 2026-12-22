<?php

/**
 * Champ d'un document de blocs. Sans JavaScript, un <textarea> portant le JSON ;
 * avec, editeur.js bâtit la palette et la composition par-dessus.
 *
 *  - id, nom, valeur   du champ ; valeur en JSON
 *  - blocs             BlockRegistry du site
 *  - medias            adresse JSON du choix d'image, ou vide
 *  - sections          sections posables (template) : {nom, libelle, obligatoire, illustration}
 *  - bibliotheque      blocs réutilisables (template) : {id, nom, url, image}
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

use APress\Core\Composition\BlockIllustrations;
use APress\Core\Composition\BlockRegistry;
use APress\Core\Ui\Html;

/** @var BlockRegistry $blocs */
$blocs = $data['blocs'];
$texte = static fn (string $clef): string => is_string($data[$clef] ?? null) ? $data[$clef] : '';
$json = static fn (mixed $valeur): string => json_encode($valeur, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

$modeles = [];
foreach ($blocs->presets() as $clef => $modele) {
    $modeles[$clef] = [...$modele, 'illustration' => BlockIllustrations::idFor($clef)];
}
?>
<textarea id="<?= Html::attr($texte('id')) ?>" name="<?= Html::attr($texte('nom')) ?>" rows="8"
          data-block-editor
          data-catalog="<?= Html::attr($json($blocs->toArray())) ?>"
          data-categories="<?= Html::attr($json($blocs->categories())) ?>"
          data-presets="<?= Html::attr($json($modeles)) ?>"
          data-sections="<?= Html::attr($json($data['sections'] ?? [])) ?>"
          data-library="<?= Html::attr($json($data['bibliotheque'] ?? [])) ?>"
          data-media-picker="<?= Html::attr($texte('medias')) ?>"><?= Html::e($texte('valeur')) ?></textarea>
