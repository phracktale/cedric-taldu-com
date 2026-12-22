<?php

declare(strict_types=1);

namespace App\Core;

use APress\Core\Exception\TemplateNotFound;
use APress\Core\Renderer;
use APress\Core\Theme\TemplatePaths;
use Closure;
use APress\Core\I18n\Locale;
use App\Service\I18n\Translator;
use APress\Core\I18n\UrlGenerator;
use Throwable;

/**
 * Rendu de gabarits PHP natifs.
 *
 * Pas de moteur de gabarits (CLAUDE.md) : du PHP, des helpers d'echappement, et
 * deux variables exactement dans la portee du gabarit.
 *
 *  - $data : le tableau fourni par le controleur ;
 *  - $url  : le generateur d'URL, pour qu'aucun chemin ne soit ecrit en dur ;
 *  - $t / $tRaw : la traduction d'interface, liee a la langue du gabarit.
 *
 * Volontairement PAS d'extract() ni de variables variables (src/CLAUDE.md) :
 * les entrees dans la portee d'un gabarit se lisent dans cette classe et nulle
 * part ailleurs. `$t` est une closure, et non une fonction globale : le
 * catalogue et la langue courante sont un etat, que le projet interdit de porter
 * en global (comme `$url`, qui depend du prefixe resolu par la requete).
 */
final class View implements Renderer
{
    /** Un nom de gabarit : segments en minuscules, tirets, sans extension. */
    private const NAME_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*(?:\/[a-z0-9]+(?:-[a-z0-9]+)*)*$/D';

    /** @var array<string, callable(): mixed> */
    private array $resolvers = [];

    /** @var array<string, mixed> */
    private array $shared = [];

    private readonly TemplatePaths $paths;

    /** Gabarits du site public, thème actif compris, résolus au premier besoin. */
    private ?TemplatePaths $frontPaths = null;

    /**
     * @param string|TemplatePaths $templates dossier unique, ou dossiers en couches
     *        (extensions, site, puis thème livré avec le site)
     * @param (Closure(): ?string)|null $frontTheme dossier templates/ du thème
     *        de façade actif, ou null pour s'en tenir à $templates. Appelé
     *        seulement au premier rendu d'un gabarit public : le back-office,
     *        les e-mails et la page d'erreur ne lisent jamais ce réglage, qui
     *        vit en base.
     */
    public function __construct(
        string|TemplatePaths $templates,
        private readonly UrlGenerator $url,
        private readonly Translator $translator,
        private readonly ?Closure $frontTheme = null,
    ) {
        $this->paths = is_string($templates) ? new TemplatePaths([$templates]) : $templates;
    }

    /**
     * Valeur commune à TOUS les gabarits (pages, partiels, e-mails, erreur),
     * sous `$data[$key]`, résolue une fois au premier rendu qui ne la fournit
     * pas lui-même. Sert à l'identité du site (Paramètres › Global).
     *
     * @param callable(): mixed $resolver
     */
    public function share(string $key, callable $resolver): void
    {
        $this->resolvers[$key] = $resolver;
        unset($this->shared[$key]);
    }

    /**
     * @param array<string, mixed> $data
     * @param string|null $layout mise en page qui recevra le rendu dans $content
     */
    public function render(string $template, array $data = [], ?string $layout = null): string
    {
        $content = $this->evaluate($this->resolve($template), $data, '');

        if ($layout === null) {
            return $content;
        }

        return $this->evaluate($this->resolve($layout), $data, $content);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function evaluate(string $file, array $data, string $content): string
    {
        foreach ($this->resolvers as $key => $resolver) {
            if (!array_key_exists($key, $data)) {
                if (!array_key_exists($key, $this->shared)) {
                    $this->shared[$key] = $resolver();
                }
                $data[$key] = $this->shared[$key];
            }
        }

        $level = ob_get_level();

        // Composition de partiels. L'en-tete, le pied de page et la vignette
        // d'œuvre servent a toutes les pages : les faire rendre par le
        // controleur et les passer en donnee obligerait chaque controleur a
        // connaitre la mise en page.
        //
        // Le partiel ne recoit QUE ce qu'on lui passe : un partiel qui
        // heriterait du contexte du parent rendrait impossible de savoir ce
        // dont il depend.
        $partial =
            /**
             * @param array<string, mixed> $partialData
             */
            fn (string $template, array $partialData = []): string
                => $this->evaluate($this->resolve($template), $partialData, '');

        // La langue du gabarit vient de son contexte ; un partiel qui n'en
        // recoit pas retombe sur le francais, langue de reference.
        $locale = ($data['locale'] ?? null) instanceof Locale ? $data['locale'] : Locale::reference();

        $t =
            /** @param array<string, string|int> $params */
            fn (string $key, array $params = []): string => $this->translator->t($key, $locale, $params);

        $tRaw =
            /** @param array<string, string|int> $params */
            fn (string $key, array $params = []): string => $this->translator->tRaw($key, $locale, $params);

        ob_start();

        try {
            // Closure statique : le gabarit n'a acces ni a $this, ni au conteneur.
            (static function (
                string $__template,
                array $data,
                UrlGenerator $url,
                string $content,
                callable $partial,
                callable $t,
                callable $tRaw,
            ): void {
                require $__template;
            })($file, $data, $this->url, $content, $partial, $t, $tRaw);

            return (string) ob_get_clean();
        } catch (Throwable $exception) {
            // Referme les tampons ouverts par le gabarit avant de propager :
            // sinon le fragment deja produit se colle a la page d'erreur.
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $exception;
        }
    }

    private function resolve(string $template): string
    {
        if (preg_match(self::NAME_PATTERN, $template) !== 1) {
            throw TemplateNotFound::forName($template);
        }

        // Nom valide, sous l'un des dossiers, casse exacte : TemplatePaths
        // applique ces contrôles à chaque couche. Seuls les gabarits
        // publics passent par le thème : il ne peut remplacer ni une page du
        // back-office, ni un e-mail, ni la page d'erreur.
        $paths = self::isFrontTemplate($template) ? $this->frontPaths() : $this->paths;

        return $paths->find($template);
    }

    private static function isFrontTemplate(string $template): bool
    {
        return $template === 'layouts/public'
            || preg_match('/^(?:front|partials|sections)\//', $template) === 1;
    }

    private function frontPaths(): TemplatePaths
    {
        if ($this->frontPaths === null) {
            $directory = $this->frontTheme !== null ? ($this->frontTheme)() : null;
            $this->frontPaths = $directory !== null ? $this->paths->prepend($directory) : $this->paths;
        }

        return $this->frontPaths;
    }
}
