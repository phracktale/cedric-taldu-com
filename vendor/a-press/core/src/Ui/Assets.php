<?php

declare(strict_types=1);

namespace APress\Core\Ui;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * Copie les fichiers statiques du cœur (administration, thème neutre, Leaflet) sous <public>/assets/apress/, où le serveur web les sert
 * sans PHP. À lancer après chaque mise à jour du cœur (bin/apress-assets).
 */
final class Assets
{
    /**
     * @return list<string> fichiers copiés
     */
    public static function publish(string $publicDirectory): array
    {
        $source = dirname(__DIR__, 2) . '/assets';
        $target = rtrim($publicDirectory, '/\\') . '/assets/apress';

        $copied = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            assert($file instanceof SplFileInfo);
            $name = str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
            $directory = dirname($target . '/' . $name);
            if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
                throw new RuntimeException('Impossible de créer ' . $directory);
            }
            if (!copy($file->getPathname(), $target . '/' . $name)) {
                throw new RuntimeException('Copie impossible : ' . $name);
            }
            $copied[] = $name;
        }

        sort($copied);

        return $copied;
    }
}
