# 13 — A-Press, CMS complet : le métier quitte le site

Demande du 2026-12-22 : A-Press porte **toute la logique du back-office et des
fonctionnalités**. Un site d'artiste ne contient plus que son `.env`, son thème, ses
contenus et ses médias.

Ce plan remplace la décision de garder la boutique dans le site (spec 12, étape 1 de
l'extension `boutique`). Les choix du §7 ont été validés le 2026-12-22. Rien n'est encore codé.

## 1. Le résultat attendu

Monter le site d'un deuxième artiste se résume à :

1. copier le site de départ fourni par A-Press, puis `composer install` ;
2. remplir `.env`, lancer `php bin/migrate.php`, créer l'administrateur ;
3. activer les extensions voulues et choisir un thème ;
4. saisir l'identité, les contenus, les tarifs et les mentions dans le back-office.

Aucune ligne de PHP à écrire. Une correction faite dans A-Press se diffuse à chaque site
par une montée de version.

**Le rendu ne change pas.** Les pages publiques restent du HTML statique écrit par le
générateur PHP du cœur, sans Astro ni Node.js. Panier, commande, espace client, envoi du
formulaire de contact et back-office restent dynamiques.

**Hors périmètre** : héberger plusieurs artistes dans une même installation, vendre des
extensions, ajouter d'autres langues que le français et l'anglais.

## 2. L'existant, mesuré

| Dépôt | Contenu |
| --- | --- |
| Site | 289 fichiers PHP dans `src/` (34 000 lignes), 9 700 lignes de gabarits, 41 000 lignes de tests |
| Cœur | 166 fichiers PHP : noyau, connexion, composition, templates, thèmes, extensions, génération statique |

Ce que la lecture du code impose au plan :

- **Le cœur sait déjà assembler un site** (`APress\Core\Site\Application`), mais
  cedrictaldu ne s'en sert pas : il câble tout dans `config/services.php` (1 500 lignes).
- **Deux modèles de contenu coexistent** : les entrées déclaratives du cœur
  (`content-model.json`, API) et les pages composées du site.
- **L'extension `boutique` n'a que des routes et un menu.** Son code est dans `src/`.
- **Prodigi est mêlé à la boutique** : dans une trentaine de fichiers de `src/`, dont le
  panier, les commandes et le paiement.
- **`Media` est rangé dans le catalogue**, alors que les pages, les blocs et les menus en
  dépendent aussi.
- **Six endroits éditoriaux connaissent les galeries ou les œuvres** : `SitePageCatalog`,
  `Chrome`, `HomeBlocks`, `MenuRenderer`, `CtaLinker` et `PlacedBlocks`.
- **Les 37 migrations du site sont déjà appliquées** sur la préproduction. Elles ne
  doivent jamais être rejouées.

## 3. La cible

| Paquet | Contenu | Dépend de |
| --- | --- | --- |
| **Cœur** `a-press/core` | L'existant, plus : langues, réglages, médias, pages et actus, menus, blocs de bibliothèque, contact et messages, anti-spam, référencement, redirections, historique, identité du site, thème neutre | — |
| **Galerie** | Rubriques, séries, œuvres, techniques, prix et disponibilité affichés | cœur |
| **Boutique** | Articles et variantes, panier, commandes, Stripe, stock, livraison, TVA, factures, espace client | cœur, galerie |
| **Prodigi** | Impression à la demande, devis, webhook, fichiers d'impression | cœur, boutique |
| **Newsletter** | Inscription, désinscription, export | cœur |
| **Site de départ** | `public/`, `bin/`, `.env.example`, Docker : aucun code métier | cœur |

Trois règles, chacune vérifiée par un test :

1. Le cœur ne connaît aucune extension, et une extension ne connaît que celles dont son
   manifeste dépend.
2. Un site sans aucune extension active fonctionne, comme toute combinaison permise.
3. Aucun nom, ville ou adresse d'un artiste n'apparaît dans `a-press`.

Le site de Cédric garde `themes/front/cedrictaldu`, son `.env`, ses médias, ses
documents et ses redirections WordPress.

## 4. Les principes techniques

### 4.1 Des points d'accroche à ajouter au cœur

Une extension déclare aujourd'hui des routes, des menus, des services, des gabarits, des
types de blocs et des panneaux d'éditeur. Il lui manque de quoi déclarer :

| Accroche | Remplace |
| --- | --- |
| Pages à générer et adresses du sitemap | `SitePageCatalog`, `SitemapController` |
| Cibles de menu et de bouton | `MenuRenderer`, `CtaLinker`, `NavMenu` |
| Rendu et données d'un bloc | `HomeBlocks`, `PlacedBlocks` |
| Sections et types de page composables | `SiteSections`, `ContentTemplate` |
| Usages d'un média | requêtes de `MediaAdminRepository` |
| Contenus historisés et restaurables | `HistoryController` |
| Encarts du tableau de bord | `DashboardRepository` |
| Routes sans effet sur les pages statiques | `StaticInvalidation` |
| Tâches périodiques | purges et libération des réservations |
| Données personnelles à exporter ou effacer | traitements RGPD |

Une accroche n'entre dans le cœur qu'avec le lot qui s'en sert.

### 4.2 Les données : adopter, jamais recréer

C'est le point le plus délicat. Chaque paquet reçoit des migrations qui créent ses tables
dans leur état final, et deux cas se présentent :

- **Site neuf** : elles s'exécutent normalement.
- **Site de Cédric** : les tables existent. Le migrateur les **adopte** : il inscrit les
  migrations comme appliquées, sans les exécuter.

L'adoption est refusée, avec un message clair, si la migration `0037` n'est pas appliquée
ou si une table n'a pas les colonnes, index et clés étrangères attendus. Aucune table n'est
renommée. Un test construit les deux bases, l'ancienne par les 37 migrations et la neuve
par les paquets, puis compare leurs schémas. Les anciennes migrations ne quittent le site
qu'une fois ce test vert et la production adoptée.

### 4.3 Les gabarits : une version neutre dans A-Press

Chaque paquet livre des gabarits publics sobres. Un thème ne surcharge que ce qu'il veut
changer, dans cet ordre : thème du site, extension, thème neutre du cœur. Le thème
`cedrictaldu` garde ses gabarits : son HTML ne bouge pas.

### 4.4 Les tests suivent le code

Chaque test part avec le code qu'il couvre, dans la même livraison. Le site garde un
parcours de bout en bout et la comparaison de ses pages générées. Chaque règle de
`06-securite.md` reste vérifiée dans le paquet qui porte le code concerné.

## 5. Les lots

Chaque lot part de `develop`, se termine par un déploiement en préproduction et laisse le
site utilisable. **Critère commun** : suites du cœur, des extensions et du site vertes,
PHPStan niveau 8, pages générées identiques, sauvegarde de la base avant toute migration.

### Lot A0 — Le site ne nomme plus Cédric dans son code
`refactor/identite-hors-du-code`

Nom, métier, ville, slogan, e-mails de secours, lieu de remise et centre de la carte
deviennent des réglages, ou restent vides. Le nom du thème par défaut, la feuille de style
et le PDF des CGV ne sont plus écrits en dur. Les valeurs actuelles sont inscrites dans les
réglages du site par une migration.

**Fait quand** : un test refuse « Taldu » et « Amiens » dans `src/`, `config/` et
`templates/`, et une base vide affiche un site sans nom d'artiste.

**Livré le 2026-12-22**, avec six précisions :

- La migration `0038` écrit les anciennes valeurs dans les réglages d'un site en service
  (il a au moins un compte). Une installation neuve ne reçoit rien, et perd le vendeur et les
  CGV posés par les migrations `0019` et `0009`.
- Sans zone réglée, la remise en main propre n'est plus proposée ni acceptée. La carte montre
  la France entière.
- `SiteContact` donne nom et adresses des e-mails : l'environnement d'abord, puis Facturation
  et Global. Sans adresse, le message à l'artiste échoue et se journalise ; ceux des clients
  partent quand même.
- Le thème de repli est `APP_THEME`, sinon le premier thème complet de `themes/front`. Chaque
  thème charge sa propre feuille de style.
- Les PDF des CGV sont le réglage `shop.terms_pdf`, sans écran d'administration. Un autre
  artiste dépose son PDF sur la page des CGV.
- Restent au nom de Cédric, hors du code applicatif : `bin/seed.php` (démonstration),
  `robots.txt`, la configuration Docker et les anciennes migrations. Ils partent aux lots
  A6 et A7.

### Lot A1 — Socle partagé et adoption des tables
`feature/coeur-socle`

Entrent dans le cœur : `Locale`, `Slug`, `Translations`, `Money`, générateur d'adresses,
réglages, redirections, `Media` et la médiathèque, anti-spam, envoi d'e-mails. Le
migrateur apprend l'adoption (§4.2).

**Fait quand** : la médiathèque tourne depuis le cœur, et l'adoption est prouvée sur une
copie de la base de préproduction.

**Livré le 2026-12-22** (cœur 0.23.0), avec cinq précisions :

- **Adoption.** `Migrator::adopt()` construit les tables attendues dans des tables
  temporaires, avec le même moteur, et les compare aux tables en place : colonnes, index,
  clés étrangères. Identiques, la migration est enregistrée sans être exécutée. Au moindre
  écart, elle est refusée en nommant la différence, et rien n'est écrit.
  `bin/migrate.php` adopte après les migrations du site.
- **Répétition** sur une copie de la base de préproduction : `core-admin` et `core-socle`
  adoptés, empreinte du contenu identique avant et après, second passage sans effet, base
  volontairement altérée refusée.
- **PHPMailer est retiré.** Comparaison sur les besoins du site : texte et HTML, noms et
  sujets accentués, adresse de réponse, SMTP sans authentification, STARTTLS et TLS direct
  sont couverts par le cœur. Une différence voulue : un mot de passe SMTP sans chiffrement
  est refusé. Les pièces jointes ne sont pas gérées, le site n'en envoie pas.
- **Médiathèque.** Le cœur ne connaît ni œuvres ni séries : le site lui déclare où un média
  sert (`SiteMediaUsages`) et ajoute ses panneaux (`SiteMediaPanels`, tailles d'impression
  et documents).
- Les largeurs des vignettes de galerie restent une règle du site, passée au `MediaStore`.

### Lot A2 — L'éditorial dans le cœur
`feature/coeur-editorial`

Pages, actus, menus, blocs de bibliothèque, contact et messages, historique, sitemap,
données structurées, en-têtes de sécurité, thème neutre. Les accroches de menu, de blocs,
de pages à générer et d'historique sont créées ici : le site y branche provisoirement ses
galeries.

**Fait quand** : un site sans galerie ni boutique s'installe, se remplit et se génère.

**Livré le 2026-12-22** (cœur 0.24.0), avec six précisions :

- **Preuve.** `SiteNeufTest` (cœur) part d'un dossier vide, l'installe, le remplit par les
  écrans d'administration et le génère, sous un préfixe et à la racine.
- **Thème neutre.** Un site sans thème a une présentation sobre, livrée par le cœur. Elle
  n'a pas de sous-menu : c'est au thème de le composer.
- **Branchement des galeries.** `src/Service/Site/SiteHooks` déclare au cœur les galeries et
  la boutique comme le fera l'extension du lot A3, qui reprendra ces classes.
- **Messages.** Un message se rattache à une référence (`artwork:12`) et non plus à une
  œuvre. La migration `0039` reprend les messages déjà reçus.
- **Menus.** Une page dépubliée disparaît du menu ; elle y laissait un lien vers une 404.
- **Scripts.** Les scripts génériques et Leaflet sont servis depuis `assets/apress/`.

### Lot A3 — Extension Galerie
`feature/extension-galerie`

Rubriques, séries, œuvres, techniques, fiches et écrans d'administration. La galerie
affiche un prix et une disponibilité, sans savoir les vendre.

**Fait quand** : la galerie fonctionne avec la boutique désactivée.

**Livré le 2026-12-23** (cœur 0.25.0, `a-press/galerie` 1.0.0), avec sept précisions :

- **Preuve.** `GalerieTest` (A-Press) installe l'extension comme un paquet Composer sur un
  site neuf, l'active, saisit une galerie et une œuvre puis génère le site, sous un préfixe
  et à la racine, sans boutique ni thème.
- **Vente.** La galerie définit le contrat `ArtworkSeller` ; la boutique le remplit
  (`ShopSeller`). Désactivée, la fiche garde prix et statut, et le formulaire ne demande
  plus ni TVA, ni poids, ni port : les valeurs enregistrées sont conservées.
- **Dépendance.** La boutique demande la galerie. L'administration refuse de désactiver la
  galerie tant que la boutique est active.
- **Tables.** Aucune n'est renommée ni déplacée. L'extension adopte celles du site ; la
  migration `0040` la déclare active. Les colonnes de vente restent dans `artworks`.
- **Menu.** Inchangé avec la boutique. Sans elle, la rubrique s'appelle « Galerie ».
- **Thème.** Les gabarits identiques au thème neutre ont rejoint l'extension ; le thème
  `cedrictaldu` garde ce qui lui est propre (vignette, bloc d'achat, visuel).
- **Reste au site** : l'écran Apparence et le tableau de bord, jusqu'au lot A6.

### Lot A4 — Extension Boutique, Prodigi détaché
`feature/extension-boutique`

En deux livraisons, pour ne jamais déplacer et découpler à la fois :

1. **Découpler sur place** : la boutique passe par une interface d'impression à la
   demande, dont Prodigi est une implémentation.
2. **Déplacer** la boutique, puis Prodigi, dans leurs extensions.

Prix, stock et statuts restent calculés par le serveur. Les adresses des webhooks Stripe et
Prodigi ne changent pas : elles sont déclarées chez ces prestataires.

**Fait quand** : un achat complet, un remboursement et une commande Prodigi passent en mode
test, et la boutique vend les originaux avec Prodigi désactivé.

**Première livraison le 2026-12-23** (découplage, le code reste dans le site) :

- **Contrat.** La boutique parle à `Service\Fulfillment\PrintOnDemand` : formats, cadrages,
  port, transmission, suivi. `Service\Prodigi` le remplit. `BoutiqueSansPrestataireTest`
  interdit de nommer un prestataire ailleurs.
- **Extension `prodigi`.** Elle s'active et se désactive seule, et demande la boutique. La
  migration `0041` la déclare active. La boutique ne peut plus être désactivée avant elle.
- **Prodigi désactivé.** Les originaux et les éditions de l'atelier se vendent ; les tirages
  à la demande sortent de la fiche, du panier et du back-office, sans rien effacer.
- **Inchangé.** Les adresses `/webhooks/prodigi/…` et `/impression/…`, les variables
  `PRODIGI_*` et les colonnes `prodigi_*`, qui servent désormais à tout imprimeur.

**Seconde livraison le 2026-12-24** (cœur 0.26.0, galerie 1.1.0, `a-press/boutique` 1.0.0,
`a-press/prodigi` 1.0.0) :

- **Deux paquets.** Code, écrans, gabarits, libellés, scripts et tests ont quitté le site. Un
  site neuf vend avec le seul thème neutre : `BoutiqueTest` y joue achat, facture et
  remboursement, `ProdigiTest` une commande d'impression, prestataires doublés.
- **Tables.** L'extension livre `0001_boutique.sql`. Ce site adopte ses douze tables sans rien
  exécuter (`AdoptionDesTablesTest`). Les contraintes `CHECK` ne sont pas comparées.
- **Newsletter.** Elle reste au site jusqu'au lot A5 : il la prête à la boutique par le contrat
  `MailingList`. Sans liste, ni le tunnel ni l'espace client ne la proposent.
- **Clés de production hors production.** Le refus passe par `StartupCheck`, seul contrôle
  d'extension qui arrête le site au lieu d'être journalisé.
- **Gardé tel quel.** Les commandes de tout site portent le préfixe `CT-` et le panier le
  cookie `ct_cart`.

**Reste à constater** : le passage réel en mode test chez Stripe et Prodigi. La préproduction n'a
pas de clé `PRODIGI_SANDBOX_API_KEY`, ni de tirage publié.

### Lot A5 — Extension Newsletter
`feature/extension-newsletter`

Petit et indépendant : il peut passer avant A4 s'il faut éprouver la mécanique des
extensions sur un cas sans risque.

### Lot A6 — Le site de Cédric s'allège
`refactor/site-sur-application`

Le démarrage passe par `Site\Application`. `src/`, `config/services.php` et les gabarits
d'administration du site disparaissent, puis les anciennes migrations (§4.2).

**Fait quand** : le site n'a plus aucune classe PHP à lui.

### Lot A7 — Site de départ et deuxième artiste fictif
`feature/site-de-depart`

Squelette, guide d'installation, journal des versions et guide de montée de version.

**Fait quand** : un artiste fictif est en ligne sur Thor en suivant le seul guide, avec un
autre thème, sans une ligne de PHP, à la racine comme sous un préfixe.

## 6. Les risques

| Risque | Parade |
| --- | --- |
| Perte ou altération de données | Adoption sans réécriture, sauvegarde, répétition sur une copie avant chaque lot |
| Régression du paiement | Lot A4 en deux temps, montants comparés avant et après, achat de test complet |
| Production en retard sur la préproduction | L'état de la production est à établir **avant A1** : l'adoption exige la migration `0037` |
| Un cœur trop gros | Ce qui ne sert pas à un site sans œuvre ni vente va dans une extension |
| Deux chantiers mêlés | Aucune fonctionnalité nouvelle pendant un déplacement ; les correctifs passent entre deux lots |

**Avant de commencer** : la recette de la refonte (spec 12) est faite, pour ne pas déplacer
du code non validé.

## 7. Choix validés le 2026-12-22

1. **Un paquet Composer par extension**, livré comme le cœur dans `vendor/a-press/`.
   Chaque site choisit et fige ses versions. Ces dépendances internes sont
   autorisées au titre de la règle 5 du projet.
2. **Les pages composées sont le modèle principal** ; les entrées déclaratives du cœur
   restent pour les contenus sur mesure et l'API. Les deux ne sont pas fusionnés.
3. **L'envoi SMTP du cœur remplace PHPMailer**, si la
   comparaison faite en A1 montre qu'il couvre les besoins du site. Sinon, PHPMailer devient
   une dépendance du cœur.
4. **Les actus dans le cœur** plutôt qu'en extension : depuis le lot T5, ce
   sont des pages.
