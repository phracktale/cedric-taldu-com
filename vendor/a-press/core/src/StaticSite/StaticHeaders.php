<?php

declare(strict_types=1);

namespace APress\Core\StaticSite;

/**
 * En-têtes de sécurité des pages servies par Apache seul, écrits dans le
 * .htaccess du dossier généré. Un fichier n'a pas de nonce : la politique de
 * sécurité du site y autorise le style en ligne par empreinte.
 */
interface StaticHeaders
{
    /**
     * @param list<string> $styleHashes empreintes `sha256-…` des blocs <style>
     * @return array<string, string>
     */
    public function staticHeaders(array $styleHashes): array;
}
