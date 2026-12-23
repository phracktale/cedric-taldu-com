<?php

/**
 * Copie les fichiers statiques du cœur A-Press et de ses extensions sous
 * public/assets/apress/. À relancer après chaque montée du cœur, puis commiter.
 *
 * Usage : php bin/apress-assets.php
 */

declare(strict_types=1);

use APress\Core\Site\ExtensionServices;
use APress\Core\Ui\Assets;

require dirname(__DIR__) . '/vendor/autoload.php';

foreach (Assets::publish(dirname(__DIR__) . '/public', ExtensionServices::directories(dirname(__DIR__))) as $fichier) {
    fwrite(STDOUT, 'public/assets/apress/' . $fichier . PHP_EOL);
}
