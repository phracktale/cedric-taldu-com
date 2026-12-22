<?php

declare(strict_types=1);

namespace APress\Core\Front;

use APress\Core\Navigation\CtaLinker;
use APress\Core\ClockInterface;
use APress\Core\Navigation\Cta;
use APress\Core\Editorial\HomeBlockData;
use APress\Core\Editorial\HomeSection;
use APress\Core\Editorial\HomeSectionForm;
use APress\Core\Editorial\HomeSections;
use APress\Core\Editorial\Post;
use APress\Core\I18n\Locale;
use APress\Core\Repository\MediaRepository;
use APress\Core\Repository\PostRepository;
use APress\Core\Repository\SettingRepository;
use APress\Core\I18n\Translator;
use APress\Core\I18n\UrlGenerator;

/**
 * Contenu des modules de l'accueil (HomeSections), sur l'accueil comme sur toute
 * page qui en porte un.
 *
 * Partagé par la vue sous `homeBlocks` et chargé au premier bloc rendu : une
 * page qui n'en a pas ne coûte rien. Les textes viennent des réglages `home.*`
 * (02-front-public §2), les actus de la base, le reste des extensions.
 */
final class HomeBlocks
{
    /** Actus récentes affichées (02-front §2, module 7). */
    private const RECENT_NEWS = 3;

    /** @var array<string, array<string, mixed>> par langue */
    private array $data = [];

    /**
     * @param iterable<HomeBlockData> $extensions
     */
    public function __construct(
        private readonly SettingRepository $settings,
        private readonly MediaRepository $medias,
        private readonly PostRepository $posts,
        private readonly ClockInterface $clock,
        private readonly UrlGenerator $url,
        private readonly CtaLinker $ctas,
        private readonly Translator $translator,
        private readonly HomeSections $sections,
        private readonly iterable $extensions = [],
    ) {
    }

    /**
     * Contexte commun : chaque partiel `partials/home/{section}` y puise ce dont
     * il a besoin.
     *
     * @return array<string, mixed>
     */
    public function data(Locale $locale): array
    {
        return $this->data[$locale->value] ??= $this->load($locale);
    }

    /** Gabarit du module que ce type de bloc montre, ou null si ce n'en est pas un. */
    public function partial(string $blockType): ?string
    {
        $section = $this->sections->ofBlock($blockType);

        return $section === null ? null : 'partials/home/' . $section->key;
    }

    /**
     * Texte saisi dans la bannière, ou null.
     */
    public function heroText(Locale $locale, string $key): ?string
    {
        return self::text($this->contents($locale)['home.hero'], $key);
    }

    /**
     * Couleur de fond de la bannière. La CSP interdit les attributs style : elle
     * passe par le <style> à nonce de la mise en page.
     */
    public function themeCss(): string
    {
        $couleur = HomeSectionForm::color($this->background()['color'] ?? null);

        return $couleur === null ? '' : '.hero { --hero-fond: ' . $couleur . '; }';
    }

    /**
     * @return array<string, mixed>
     */
    private function load(Locale $locale): array
    {
        $contenu = $this->contents($locale);
        $fond = $this->background();
        $portrait = HomeSectionForm::common($this->settings->json('home.studio'))['portrait_media_id'] ?? null;

        $medias = $this->medias->findByIds(array_values(array_filter([
            $fond['media_id'] ?? null,
            $portrait,
        ], 'is_int')));

        $contenus = [];
        foreach ($this->sections->all() as $section) {
            $contenus[$section->dataKey()] = $contenu[$section->setting];
        }

        $donnees = [
            ...$contenus,
            'locale' => $locale,
            'texte' => self::text(...),
            'cellules' => self::listIn($contenu['home.triptych'], 'cells'),
            'paragraphes' => self::listIn($contenu['home.studio'], 'paragraphs'),
            'recentPosts' => $this->posts->findRecent($this->clock->now(), self::RECENT_NEWS),
            'articleUrl' => fn (Post $post): string => $this->url->route(
                'blog.show',
                ['locale' => $locale->value, 'slug' => $post->slug($locale)->value],
            ),
            'newsIndexUrl' => $this->url->route('blog.index', ['locale' => $locale->value]),
            'medias' => $medias,
            'ctas' => $this->ctas($locale),
            'heroBackground' => [
                'media' => is_int($fond['media_id'] ?? null) ? ($medias[$fond['media_id']] ?? null) : null,
                'color' => HomeSectionForm::color($fond['color'] ?? null),
                'tone' => ($fond['tone'] ?? null) === 'papier' ? 'papier' : 'encre',
            ],
            'studioPortrait' => is_int($portrait) ? ($medias[$portrait] ?? null) : null,
        ];

        foreach ($this->extensions as $extension) {
            $ajouts = $extension->data($locale, $contenu);
            if (is_array($ajouts['medias'] ?? null)) {
                $donnees['medias'] += $ajouts['medias'];
            }
            $donnees += $ajouts;
        }

        return $donnees;
    }

    /**
     * @return array<mixed>
     */
    private function background(): array
    {
        $fond = HomeSectionForm::common($this->settings->json('home.hero'))['background'] ?? null;

        return is_array($fond) ? $fond : [];
    }

    /**
     * Contenus de tous les modules, en UNE requête.
     *
     * @return array<string, array<string, mixed>> par réglage
     */
    private function contents(Locale $locale): array
    {
        $reglages = array_map(static fn (HomeSection $s): string => $s->setting, $this->sections->all());

        return $this->settings->manyForLocale(array_values($reglages), $locale);
    }

    /**
     * Boutons des sections : libellé saisi, ou libellé par défaut de la section.
     *
     * @return array<string, array{cta: Cta, href: string}>
     */
    private function ctas(Locale $locale): array
    {
        $ctas = [];

        foreach ($this->sections->all() as $section) {
            if ($section->cta === null) {
                continue;
            }
            $cta = $this->ctas->fromSetting(
                $section->key,
                $this->settings->json($section->setting),
                $locale,
                $this->translator->tRaw($section->cta['label'], $locale),
            );

            if ($cta !== null) {
                $ctas[$section->key] = $cta;
            }
        }

        return $ctas;
    }

    /**
     * @param  array<string, mixed> $source
     * @return list<mixed>
     */
    private static function listIn(array $source, string $key): array
    {
        return is_array($source[$key] ?? null) ? array_values($source[$key]) : [];
    }

    /**
     * @param array<string, mixed> $source
     */
    private static function text(array $source, string $key): ?string
    {
        $value = $source[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
