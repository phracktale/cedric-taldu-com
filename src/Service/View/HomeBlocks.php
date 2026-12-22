<?php

declare(strict_types=1);

namespace App\Service\View;

use APress\Core\ClockInterface;
use App\Domain\Editorial\Cta;
use App\Domain\Editorial\HomeSectionForm;
use App\Domain\Editorial\Post;
use APress\Core\I18n\Locale;
use App\Repository\ArtworkRepository;
use App\Repository\CategoryRepository;
use APress\Core\Repository\MediaRepository;
use App\Repository\PostRepository;
use APress\Core\Repository\SettingRepository;
use App\Service\I18n\Translator;
use APress\Core\I18n\UrlGenerator;

/**
 * Contenu des blocs de l'accueil (HomeBlock), sur l'accueil comme sur toute page
 * qui en porte un.
 *
 * Partagé par la vue sous `homeBlocks` et chargé au premier bloc rendu : une
 * page qui n'en a pas ne coûte rien. Les textes viennent des réglages `home.*`
 * (02-front-public §2), les galeries, œuvres et actus de la base.
 */
final class HomeBlocks
{
    /** Réglages lus, en UNE requête. */
    private const SETTINGS = [
        'home.hero',
        'home.showcase',
        'home.triptych',
        'home.galleries',
        'home.shop',
        'home.studio',
        'home.news',
        'home.contact',
    ];

    /** Actus récentes affichées (02-front §2, module 7). */
    private const RECENT_NEWS = 3;

    /** @var array<string, array<string, mixed>> par langue */
    private array $data = [];

    public function __construct(
        private readonly SettingRepository $settings,
        private readonly CategoryRepository $categories,
        private readonly ArtworkRepository $artworks,
        private readonly MediaRepository $medias,
        private readonly PostRepository $posts,
        private readonly ClockInterface $clock,
        private readonly UrlGenerator $url,
        private readonly CtaLinker $ctas,
        private readonly Translator $translator,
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

    /**
     * Texte saisi dans la bannière, ou null.
     */
    public function heroText(Locale $locale, string $key): ?string
    {
        return self::text($this->settings->manyForLocale(self::SETTINGS, $locale)['home.hero'], $key);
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
        $contenu = $this->settings->manyForLocale(self::SETTINGS, $locale);
        $rubriques = $this->categories->findPublished();
        $fond = $this->background();
        $portrait = HomeSectionForm::common($this->settings->json('home.studio'))['portrait_media_id'] ?? null;

        $vitrine = $this->artworks->findByIds(self::artworkIds($contenu['home.showcase']));
        $medias = $this->medias->findByIds(array_values(array_filter([
            $fond['media_id'] ?? null,
            $portrait,
            ...array_map(static fn ($oeuvre): ?int => $oeuvre->primaryMediaId, $vitrine),
        ], 'is_int')));

        return [
            'locale' => $locale,
            'texte' => self::text(...),
            'hero' => $contenu['home.hero'],
            'triptych' => $contenu['home.triptych'],
            'galleries' => $contenu['home.galleries'],
            'cellules' => self::listIn($contenu['home.triptych'], 'cells'),
            'shop' => $contenu['home.shop'],
            'studio' => $contenu['home.studio'],
            'paragraphes' => self::listIn($contenu['home.studio'], 'paragraphs'),
            'news' => $contenu['home.news'],
            'contact' => $contenu['home.contact'],
            'recentPosts' => $this->posts->findRecent($this->clock->now(), self::RECENT_NEWS),
            'articleUrl' => fn (Post $post): string => $this->url->route(
                'blog.show',
                ['locale' => $locale->value, 'slug' => $post->slug($locale)->value],
            ),
            'newsIndexUrl' => $this->url->route('blog.index', ['locale' => $locale->value]),
            'rubriques' => $rubriques,
            'vitrine' => $vitrine,
            'medias' => $medias,
            'ctas' => $this->ctas($locale, $rubriques),
            'heroBackground' => [
                'media' => is_int($fond['media_id'] ?? null) ? ($medias[$fond['media_id']] ?? null) : null,
                'color' => HomeSectionForm::color($fond['color'] ?? null),
                'tone' => ($fond['tone'] ?? null) === 'papier' ? 'papier' : 'encre',
            ],
            'studioPortrait' => is_int($portrait) ? ($medias[$portrait] ?? null) : null,
        ];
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
     * Œuvres choisies par l'artiste, dans l'ordre choisi : celle du milieu est
     * présentée plus haute que les deux autres.
     *
     * @param  array<string, mixed> $setting
     * @return list<int>
     */
    private static function artworkIds(array $setting): array
    {
        $ids = [];

        foreach (self::listIn($setting, 'artwork_ids') as $id) {
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    /**
     * Boutons des sections : libellé saisi, ou libellé par défaut de la section.
     *
     * @param  list<\App\Domain\Catalog\Category> $rubriques
     * @return array<string, array{cta: Cta, href: string}>
     */
    private function ctas(Locale $locale, array $rubriques): array
    {
        $ctas = [];

        foreach (HomeSectionForm::CTA_DEFAULTS as $section => $defaut) {
            $cta = $this->ctas->fromSetting(
                $section,
                $this->settings->json(HomeSectionForm::settingKey($section)),
                $locale,
                $rubriques,
                $this->translator->tRaw($defaut['label'], $locale),
            );

            if ($cta !== null) {
                $ctas[$section] = $cta;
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
