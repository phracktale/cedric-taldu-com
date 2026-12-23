<?php

declare(strict_types=1);

namespace APress\Core\Ui;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * Copie les fichiers statiques du cœur et des extensions sous
 * <public>/assets/apress/, où le serveur web les sert sans PHP. À lancer après
 * chaque mise à jour (bin/apress-assets).
 */
final class Assets
{
    /**
     * @param  list<string> $extensionDirectories dossiers d'extensions ; le dossier
     *         assets/ de chacune va dans assets/apress/<extension>/
     * @return list<string> fichiers copiés
     */
    public static function publish(string $publicDirectory, array $extensionDirectories = []): array
    {
        $target = rtrim($publicDirectory, '/\\') . '/assets/apress';
        $copied = self::copy(dirname(__DIR__, 2) . '/assets', $target, '');

        foreach ($extensionDirectories as $directory) {
            foreach (glob($directory . '/*/extension.json') ?: [] as $manifest) {
                $extension = dirname($manifest);
                if (is_dir($extension . '/assets')) {
                    $copied = [...$copied, ...self::copy($extension . '/assets', $target, basename($extension) . '/')];
                }
            }
        }

        sort($copied);

        return $copied;
    }

    /**
     * @return list<string>
     */
    private static function copy(string $source, string $target, string $prefix): array
    {
        $copied = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            assert($file instanceof SplFileInfo);
            $name = $prefix . str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
            $directory = dirname($target . '/' . $name);
            if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
                throw new RuntimeException('Impossible de créer ' . $directory);
            }
            if (!copy($file->getPathname(), $target . '/' . $name)) {
                throw new RuntimeException('Copie impossible : ' . $name);
            }
            $copied[] = $name;
        }

        return $copied;
    }
}
