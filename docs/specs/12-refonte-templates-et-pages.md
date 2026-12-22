# 12 — Refonte du système de templates et de pages

Chantier décidé le 2026-12-22. Il remplace le modèle actuel, où une « template »
n'est qu'un réglage `template.{type}` par type de contenu codé en dur, par un
**modèle de templates nommées, archivables, appliquées à des pages typées**.

Le moteur remonte dans le cœur A-Press : c'est une fonction de CMS, pas une
particularité de cedrictaldu.com.

## 1. Le cap d'A-Press, qui commande tout le reste

A-Press est un **moteur de création de site statique**, qui doit être
**utilisable comme WordPress**.

Trois conséquences directes sur ce chantier :

1. **Le catalogue de blocs doit être extensible.** Un bloc « vitrine d'œuvres »
   n'est pas un bloc universel de CMS. Le cœur ne livre que les blocs universels
   et ouvre un point d'accroche pour les autres — le modèle WordPress, où les
   greffons enregistrent leurs blocs. Le site et ses extensions (`formulaires`,
   `ecoindex`, `boutique`) déclarent les leurs.
2. **Les blocs se partagent en deux familles**, et la distinction est structurante
   pour un site statique :
   - **blocs cuits à la génération** — derniers articles, grille de galeries,
     vitrine : ils interrogent la base *au moment de la génération* et sont figés
     dans le HTML produit ;
   - **blocs vivants à la requête** — panier, tunnel, formulaire : ils exigent du
     PHP à l'exécution.
3. **Le back-office est présenté comme WordPress**, et non comme le site qu'il
   administre.

**La boutique reste telle qu'elle** (décision du 2026-12-22) : elle fonctionne,
son extraction en extension n'est pas au programme, et ce chantier n'y touche pas.
Ses blocs et ses compositions sont déclarés par le site.

## 2. Décisions prises

| Sujet | Décision |
| --- | --- |
| Emplacement du moteur | **Cœur A-Press** (`packages/core`) |
| Catalogue de blocs | **Extensible**, via un point d'accroche du cœur |
| Unification des contenus | **Migration complète** : accueil, contact et actus deviennent des pages ; les `posts` deviennent des pages enfants de la rubrique Actus |
| Galeries et œuvres | **Restent dans la boutique**, hors du modèle de page. La boutique n'est pas touchée par ce chantier |
| Types de page | **Trois** : Page, Rubrique, Contact |
| Templates livrées | Page générique, Rubrique générique, Actus, Contact. « Actus » est une template de **type Rubrique** livrée d'origine, choisie à la main |
| Application d'une template | **Copie complète** (structure, style, contenu de démonstration). La page garde une référence d'information, aucun lien vivant. Rechoisir une template **réécrit** la composition, après confirmation explicite |
| Archivage | Masquée du choix à la création et de la liste courante, **restaurable**, **lecture seule** tant qu'elle est archivée. Les quatre templates d'origine ne sont ni archivables ni supprimables |
| Illustrations des blocs | **SVG filaires livrés avec le cœur**, inlinés dans la palette. Les blocs de bibliothèque téléversent la leur |
| Réutilisation | Blocs et structures : autant de fois qu'on veut, plus aucun grisage. Sections liées à un champ de l'entrée (Titre, Contenu, Couverture, Formulaire) : **uniques**, grisées une fois posées |
| Habillage du back-office | **`wp-like` devient le seul habillage**, « classique » est retiré |
| Compatibilité du cœur | **Aucune contrainte** : `saga-ingenierie.eu` est abandonné, cedrictaldu.com est le seul consommateur. Le cœur peut casser et se refactoriser librement |

## 3. État actuel, pour mémoire

Ce que la refonte remplace :

- `App\Domain\Editorial\ContentTemplate` — pas une entité. Une composition par
  type, cinq types en dur dans `TYPES`, stockée dans le réglage `template.{type}`.
- `App\Domain\Editorial\BlockCatalog` — onze types de blocs en dur, catégories
  `base` et `layout`, six modèles de section (`presets()`). **Non extensible.**
- `App\Domain\Editorial\ContentBlock` + table `content_blocks` — bibliothèque de
  blocs réutilisables, placés sous la clef `block:{id}`.
- `App\Domain\Editorial\HomeLayout` — huit sections d'accueil à type fixe, ordre
  et activation seulement, réglage `home.layout`.
- Écrans : `Paramètres › Templates` (un composeur par type), `Contenus › Blocs`,
  `Contenus › Accueil`, `Contenus › Contact`, `Contenus › Actus`.

Quatre contraintes que l'état actuel impose et qu'il faut lever :

1. **Une page ne se crée pas.** `config/routes.php` n'expose que `index`, `edit`,
   `update`, `togglePublication` : les pages sont fixes, identifiées par un `code`
   (`about`, `booklet`, `legal`, `privacy`, `terms`). Il faut ajouter création,
   suppression, slug libre et hiérarchie.
2. **Les actus sont une autre table.** `posts` / `post_translations`, avec
   `event_date`, `event_place` et la publication différée (`is_published` ET
   `published_at <= maintenant`). La migration doit porter ces champs.
3. **Trois sections d'accueil sont dynamiques.** `vitrine`, `galeries` et `actus`
   ne portent pas de contenu : elles interrogent la boutique et l'éditorial. En
   devenant une page composée, l'accueil a besoin de blocs équivalents — des blocs
   **cuits à la génération**, déclarés par le site.
4. **L'habillage WordPress existe mais n'est qu'une option.** `theme.admin` vaut
   « classique » par défaut, c'est-à-dire la mise en page calquée sur le site. Le
   thème `wp-like` ([themes/admin/wp-like/](../../themes/admin/wp-like/)) et la
   feuille `admin.css` du cœur sont **déjà** écrits façon WordPress (`body.wp-admin`,
   `.postbox`, `.notice`, palette `#2271b1` / `#1d2327`). Il reste à en faire le
   seul habillage et à retirer `public/assets/css/admin.css` (576 lignes aux
   couleurs du site).

## 4. Modèle cible

### 4.1 Dans le cœur — `APress\Core\Composition`

| Classe | Rôle |
| --- | --- |
| `Block` | Nœud de composition : type, props, enfants |
| `BlockType` | **Définition d'un type**, déclarable de l'extérieur : libellé, catégorie, schéma, illustration, famille (cuit / vivant) |
| `BlockRegistry` | Registre des types. Le cœur enregistre les siens ; le site et ses extensions ajoutent les leurs via `Hooks::addBlockType()` |
| `BlockIllustrations` | Vignettes SVG filaires, une par type et par modèle de section |
| `Composition` | Liste ordonnée de nœuds, profondeur d'imbrication bornée |
| `CompositionSanitizer` | Assainissement à l'écriture : types connus du registre, props déclarées, profondeur, taille |
| `Template` | Entité : titre, type, composition par langue, livrée d'origine, date d'archivage |
| `TemplateKind` | Énumération : `Page`, `Rubrique`, `Contact` |
| `TemplateRepository` | Interface, avec `PdoTemplateRepository` |
| `TemplateApplication` | Copie d'une template vers une page, et réécriture après confirmation |

`BlockCatalog` disparaît au profit de `BlockRegistry` : un catalogue statique ne
peut pas être étendu par une extension.

Le composeur (JS, CSS, vues d'administration) rejoint `packages/core/assets` et
`packages/core/templates/admin`.

### 4.2 Catégories de blocs

- **`base`** — texte, titre, image, citation, séparateur, bouton, texte + image,
  bannière. Livrés par le cœur, enrichis d'une illustration.
- **`structure`** — ce qui accueille des enfants : section, colonnes (2, 3, 4 avec
  proportions). C'est la « rubrique structure » demandée. Une cellule de structure
  accepte **une section, une structure ou un bloc**, jusqu'à une profondeur de
  trois niveaux (hypothèse, voir §7).
- **`dynamique`** — déclarés par le site, hors du cœur : vitrine d'œuvres, grille
  de galeries, derniers articles, carte, formulaire. Chacun porte sa famille, cuit
  ou vivant.

La catégorie `layout` disparaît, répartie entre `base` et `structure`. La section
`blocks` de `ContentTemplate::TYPES` disparaît aussi : les blocs s'ajoutent
directement dans le gestionnaire de template.

### 4.3 Dans le site

- `pages` gagne : `page_type`, `template_id`, `parent_id`, `position`,
  `event_date`, `event_place`, `published_at`.
- `page_translations.blocks` porte la composition de la page (la colonne existe
  déjà, créée par `0013_page_blocks.sql`).
- `posts` et `post_translations` sont migrées puis abandonnées.
- `ContentTemplate` disparaît.

## 5. Écrans

**`Paramètres › Templates`** — uniquement la liste des titres, et un bouton
« Nouvelle template ». Par ligne, le titre, puis les actions ferrées à droite :

| Template active | Template archivée |
| --- | --- |
| Éditer · Archiver | Restaurer · Supprimer |

Les quatre templates livrées d'origine n'affichent qu'« Éditer ».

**`Paramètres › Templates › {id}`** — le composeur. Palette à gauche, groupée par
catégorie, chaque élément avec **son nom et son illustration**. Composition à
droite, chaque élément posé affichant lui aussi nom et illustration.

**`Paramètres › Blocs`** — la bibliothèque, déplacée depuis `Contenus`. Un bloc de
bibliothèque téléverse son illustration via la médiathèque.

**`Contenus › Pages`** — liste unifiée et hiérarchique : accueil, contact, actus et
ses enfants, pages. Création, suppression, publication. Sur chaque page : le choix
du **type** (Rubrique, Page, Contact) et de la **template**, puis le **composeur
complet** — on y ajoute, modifie, déplace et supprime blocs, structures et
sections exactement comme dans l'éditeur de template.

Les entrées `Contenus › Accueil`, `Contenus › Contact` et `Contenus › Actus`
disparaissent du menu, redirigées vers leur page.

## 6. Découpage en lots

Un lot par branche, suite verte et revue de sécurité avant le suivant, selon la
règle du projet. Chaque lot livre un bump du cœur et la recopie du `vendor/` du
site dans le même commit.

### Lot T0 — Le back-office est présenté comme WordPress
`feature/bo-wordpress` · cœur **0.17.0**

`wp-like` devient le seul habillage : le réglage `theme.admin` et le choix
« classique » sont retirés, la mise en page wp-like devient celle du cœur, et
`public/assets/css/admin.css` fusionne dans `admin.css` du cœur. L'écran
`Paramètres › Thèmes` ne garde que les thèmes de façade.

Indépendant du reste et immédiatement visible : il vient en premier.

**Fait quand** : tout écran d'administration, du site comme du cœur comme des
extensions, est rendu façon WordPress, et plus aucune règle CSS du back-office ne
vient de la palette du site.

### Lot T1 — Le moteur de composition remonte dans le cœur, et devient extensible
`feature/composition-dans-le-coeur` · cœur **0.19.0**

`Block`, `BlockSanitizer`, `BlockPlacement`, `PlacedBlocks` et leurs tests passent
dans `APress\Core\Composition`. `BlockCatalog` devient `BlockRegistry`, alimenté
par le cœur puis de l'extérieur (`Hooks::addBlockType()`). Chaque type porte sa
famille, cuit ou vivant.

**Fait quand** : les deux suites sont vertes, le site se comporte à l'identique, et
un type de bloc enregistré hors du cœur apparaît dans la palette et survit à
l'assainissement.

**Livré le 2026-12-22**, avec deux précisions :

- `PlacedBlocks` reste dans le site : il assemble des blocs avec les `Media` et les
  langues du site, que le cœur ne connaît pas. `ContentBlock` et le contrat
  `BlockLibrary` sont, eux, dans le cœur.
- Le bloc « Carte interactive » et l'appel à l'action qui mène à la galerie sont
  déclarés par le site, dans `App\Service\Content\SiteBlocks`. La carte passe donc
  en dernier dans la palette. Le rendu d'un type de bloc reste au thème de façade.

### Lot T2 — Les templates deviennent des entités
`feature/templates-entites` · cœur **0.20.0**

Table `templates`, entité, énumération, dépôt PDO. Création, édition, archivage,
restauration, suppression. Les quatre templates livrées, protégées. L'écran
`Paramètres › Templates` devient la liste de titres demandée.

**Fait quand** : on crée, édite, archive, restaure et supprime une template, une
template archivée n'apparaît plus au choix et n'est plus modifiable, et aucune des
quatre templates d'origine ne peut être archivée ni supprimée.

**Livré le 2026-12-22**, avec quatre précisions :

- Les templates ne pilotent encore aucune page : elles le feront au lot T4, avec le
  type de page. L'absence d'une template archivée « au choix » se vérifiera donc là.
- D'ici là, l'ancien écran de composition par type de contenu reste, renommé
  `Boutique › Mise en page` (`/admin/mise-en-page`). Les compositions « galerie » et
  « œuvre » y restent définitivement, celles des pages, actus et contact jusqu'à T5.
- Les sections document PDF, carte et mention RGPD sont déclarées par le site, dans
  `App\Service\Content\SiteSections`.
- Dans une template, un bloc se pose déjà autant de fois qu'on veut ; une section, une
  seule fois. Les autres écrans perdront le grisage au lot T3.

Corrigé au passage : l'enregistrement automatique recréait un « nouveau bloc » à
chaque changement suivant de la composition.

### Lot T3 — Structures, réutilisation, illustrations
`feature/structures-et-illustrations` · cœur **0.21.0**

Catégorie `structure`, imbrication bornée, cellules accueillant sections,
structures et blocs. Suppression de la section « Blocs ». Illustrations SVG
filaires, téléversement pour les blocs de bibliothèque. Palette et composition
affichant nom et illustration. Fin du grisage, sauf sections liées à un champ.

**Fait quand** : on pose deux fois le même bloc, on imbrique une structure dans
une cellule, chaque élément de la palette et de la composition porte son nom et
son illustration, et seules les sections de champ restent uniques.

**Livré le 2026-12-22**, avec cinq précisions :

- L'éditeur de blocs devient **l'éditeur unique** : templates, blocs de bibliothèque,
  pages et actus. Il vit dans le cœur (`assets/editeur.js`, `assets/editeur.css`,
  gabarit `admin/composition/editeur`).
- Une composition de template est un arbre de blocs, le format des pages : la copie du
  lot T4 est directe. S'y ajoutent les nœuds `field:{section}` et `library`. Les
  compositions en clefs du lot T2 se relisent telles quelles.
- Une colonne est une vraie cellule (type `column`) qui accueille plusieurs éléments.
  Les anciens contenus, posés directement dans les colonnes, se rendent comme avant.
- Trois niveaux de structure au plus, une colonne n'en comptant pas un ; l'éditeur
  l'explique au lieu de laisser l'enregistrement effacer.
- `Contenus › Accueil` et `Boutique › Mise en page` gardent l'ancien compositeur, avec
  son grisage et sa section « Blocs », jusqu'à leur remplacement (T4 et T5).

### Lot T4 — Le type de page et la copie de template
`feature/pages-typees` · cœur **0.22.0** + site

Colonnes `page_type`, `template_id`, `parent_id`, `position` sur `pages`. Choix du
type et de la template sur une page. Copie complète à l'application. Réécriture
après confirmation explicite au changement de template. Composeur complet dans
l'éditeur de page.

**Fait quand** : créer une page applique « Page générique », créer une rubrique
applique « Rubrique générique », modifier une template n'affecte aucune page
existante, et changer la template d'une page avertit avant d'écraser.

**Livré le 2026-12-22**, avec sept précisions :

- La composition d'une page se lit dans `page_translations.blocks`, sections comprises. Une
  page d'avant ce lot n'y a que des blocs : elle garde sa mise en page (titre, couverture,
  contenu, blocs, document), sans reprise de données. Le réglage `template.page` ne sert plus.
- À la copie, les blocs de bibliothèque de la template sont recopiés eux aussi. Posés à la
  main dans une page, ils restent des références, comme sur l'accueil.
- L'adresse d'une page libre est `/{langue}/{slug}`, sans les slugs de ses pages parentes. Un
  slug déjà pris, par une page ou par une route du site ou d'une extension, est numéroté. En
  changer crée la redirection 301.
- La hiérarchie sert la liste, le fil d'Ariane et la section « Pages de la rubrique ».
- Une page naît non publiée. Les cinq pages à code fixe gardent leur adresse et ne se
  suppriment pas. Une page supprimée se restaure depuis l'historique.
- Une page qui porte le formulaire de contact n'est jamais générée en statique (horodatage
  signé) ; ses messages arrivent avec les autres.
- `event_date`, `event_place` et `published_at` arrivent au lot T5, avec les actus. Le menu ne
  propose encore que les pages fixes : une page libre s'y pose par un lien direct.

### Lot T5 — Migration des contenus
`feature/migration-contenus` · site seul

Blocs cuits à la génération (derniers articles, vitrine, grille de galeries),
déclarés par le site. Accueil, contact et actus deviennent des pages ; les `posts`
deviennent des pages enfants de la rubrique Actus, dates d'événement et
publication différée comprises. Reprise des URLs publiques, des redirections 301,
du `sitemap`, des `hreflang`, du fil d'Ariane et de la génération statique.

**Fait quand** : toutes les anciennes adresses répondent (200 ou 301), la façade
est identique à l'œil, et `BasePathTest` rejoue l'ensemble sous `/cedric-taldu`.

C'est le lot le plus risqué : il touche des URLs indexées et des données réelles.
Il vient en dernier, après que le schéma est en place et éprouvé.

**Livré le 2026-12-22**, avec huit précisions :

- Le rôle d'une page (`App\Domain\Editorial\PageRole`) se déduit de son code et de sa
  page parente : accueil (`home`), Actus (`news`), Contact (`contact`), actu (page rangée
  sous Actus), ou page ordinaire. Il donne sa route et sa mise en page d'origine.
- Les huit modules de l'accueil sont des blocs du site (`HomeBlock`), utilisables sur
  toute page. Leur contenu reste unique, dans les réglages `home.*`, et s'édite depuis la
  fiche de la page Accueil.
- Une actu créée sans template choisie garde la mise en page des actus. Sa composition
  s'édite ; `Boutique › Mise en page` ne règle plus que les galeries et les œuvres.
- Déplacer une page dans Actus, ou l'en sortir, change son adresse : l'ancienne redirige.
- `published_at` programme une publication. La première visite après l'heure dite périme le
  site statique (`DuePublications`, appelé par `/api/etat`) : aucune tâche de fond.
- Les champs « pour les moteurs » des pages et des actus, jusque-là ignorés, donnent le
  titre et la description de la page publique.
- Les pages créées en back-office s'ajoutent aux menus du site.
- `posts`, `post_translations` et `home.layout` restent en base, plus lus. Les anciennes
  adresses d'administration mènent à la page correspondante.

## 7. Hypothèses retenues, à corriger si elles sont fausses

1. **Profondeur d'imbrication bornée à trois niveaux** (une section, une structure
   dans une cellule, un bloc dans sa cellule). Sans borne, le rendu récursif et
   l'assainisseur sont exposés à un document absurde ou malveillant.
2. **L'illustration d'un bloc de bibliothèque passe par la médiathèque**, comme
   toute image du site.
3. **La composition d'une template est traduisible** FR/EN avec repli FR, comme
   celle d'un bloc de bibliothèque.
4. **Les compositions galerie et œuvre** (`template.category`, `template.artwork`)
   restent des réglages, déplacées sous `Boutique › Mise en page`, pour que
   `Paramètres › Templates` ne liste que des templates de page. La boutique n'est
   pas touchée au-delà de ce déplacement d'écran.

## 8. Le générateur statique est dans le cœur (fait, 0.18.0)

Né dans le site avant l'existence du paquet `a-press/core`, le générateur vit
depuis le cœur **0.18.0** dans `APress\Core\StaticSite`. Le site n'en garde que ce
que lui seul connaît, derrière trois interfaces :

| Interface du cœur | Implémentation du site | Rôle |
| --- | --- | --- |
| `PageCatalog` | `App\Service\StaticSite\SitePageCatalog` | galeries, œuvres, actus et pages à rendre |
| `GenerationStore` | `App\Service\StaticSite\SettingsGenerationStore` | état gardé dans le réglage `static.generation`, lu sans cache |
| `StaticHeaders` | `App\Http\Middleware\SecurityHeaders` | mêmes règles de sécurité que PHP, style autorisé par empreinte |

`StaticInvalidation` reste dans le site : elle nomme ses routes d'écriture.

**Écart avec le plan initial.** EcoIndex devait devenir un point d'accroche, au motif
que c'est déjà une extension. Or l'extension `ecoindex` enregistre des mesures faites
ailleurs, par un navigateur ; elle ne contient pas la formule. La formule est un calcul
pur, sans dépendance : elle accompagne donc le générateur, qui note chaque page écrite.
