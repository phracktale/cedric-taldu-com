<?php

/**
 * Médiathèque : documents PDF des pages (compte rendu client du 2026-10-12 :
 * « dans la médiathèque on ne peut envoyer que de l'image ? »). Le PDF du livret
 * se dépose sur la fiche de sa page ; c'est ici que l'artiste l'a cherché.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 */

declare(strict_types=1);

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';

/** @var list<array{id: int, code: string, titre: string, depose: bool}> $documents */
$documents = is_array($data['documents'] ?? null) ? $data['documents'] : [];
?>
<section aria-labelledby="documents-titre">
    <h2 id="documents-titre">Documents PDF</h2>
    <p class="aide">
        La médiathèque range les images. Un PDF — le livret, par exemple — se dépose sur la fiche
        de sa page : un bouton « Télécharger » s’affiche alors sur la page publique.
    </p>
    <div class="tableau-defilant">
        <table class="tableau">
            <thead>
                <tr>
                    <th scope="col">Page</th>
                    <th scope="col">Document</th>
                    <th scope="col" class="colonne-actions">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($documents as $document) : ?>
                <?php $fiche = $base . '/admin/pages/' . $document['id'] . '#document-pdf'; ?>
                <tr>
                    <td><?= e($document['titre']) ?></td>
                    <?php if ($document['depose']) : ?>
                    <td><a href="<?= attr($url->route('page.document', ['code' => $document['code']])) ?>" target="_blank" rel="noopener">Voir le PDF</a></td>
                    <td><a class="bouton bouton--secondaire" href="<?= attr($fiche) ?>">Remplacer</a></td>
                    <?php else : ?>
                    <td>Aucun PDF</td>
                    <td><a class="bouton bouton--secondaire" href="<?= attr($fiche) ?>">Déposer un PDF</a></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
