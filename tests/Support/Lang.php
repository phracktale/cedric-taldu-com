<?php

declare(strict_types=1);

namespace Tests\Support;

use APress\Core\I18n\Translator;
use Tests\Support\Doubles\RecordingLogger;

/**
 * Fabrique un {@see Translator} depuis les VRAIS catalogues du projet, pour les
 * tests qui construisent une {@see \APress\Core\View\View} sans passer par le conteneur.
 *
 * Mode strict : une clé manquante lève, comme hors production — un test qui rend
 * un gabarit se traduisant sur une clé absente échoue franchement.
 */
final class Lang
{
    public static function translator(): Translator
    {
        $root = dirname(__DIR__, 2);

        $catalogues = [];
        foreach (['fr', 'en'] as $langue) {
            // Comme EditorialServices : les libellés du cœur, des extensions, puis du site.
            $catalogues[$langue] = [
                ...require $root . '/vendor/a-press/core/lang/' . $langue . '.php',
                ...require $root . '/vendor/a-press/galerie/lang/' . $langue . '.php',
                ...require $root . '/vendor/a-press/boutique/lang/' . $langue . '.php',
                ...require $root . '/resources/lang/' . $langue . '.php',
            ];
        }

        return new Translator($catalogues, true, new RecordingLogger());
    }
}
