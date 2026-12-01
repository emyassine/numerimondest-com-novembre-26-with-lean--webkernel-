# MANDATORY EXECUTION DIRECTIVE — COMPLETE THE IMPLEMENTATION

You are resuming an existing implementation task after context compaction.

The original specification, the agreed implementation plan, previous decisions, and the persistent implementation checklist remain authoritative.

You have already spent multiple execution turns delivering isolated changes and returning intermediate reports while the overall implementation remained incomplete.

This behaviour must stop.

**Your responsibility is to deliver the entire working implementation, not a succession of partially implemented features and progress reports.**

You have full authorization to execute the entire agreed plan without requesting intermediate approval.

## 1. Immediate execution — no acknowledgment

Do not acknowledge this message.

Do not apologize.

Do not tell me that I am right.

Do not announce that you are resuming the implementation.

Do not explain what you intend to do.

Do not produce another implementation plan.

Do not repeat your previous findings.

Do not return another message explaining that the implementation remains incomplete.

Your next action must be a concrete tool call that advances the implementation.

Recover the persistent checklist, inspect only what is necessary to resume the work, and immediately proceed with implementation.

**When actionable work remains, execute it instead of describing it.**

## 1. Ce que contient réellement le projet aujourd’hui

J’ai lu le module Perfex, le modèle d’offre, le stockage, les lecteurs du site, les routes et le sélecteur. J’ai aussi ouvert la base locale en lecture seule. **Sa révision publiée est la 8. Elle contient 58 enregistrements d’offre.** Son document publié possède une seule clé, `offerings`. Le questionnaire et ses options vivent aujourd’hui ailleurs.

| Où | Ce qui existe | Ce qui doit changer |
|---|---|---|
| `account/modules/nm_offerings/` | Module Perfex avec permissions, liste, édition, brouillon et publication. Il utilise déjà `OfferingStore`. Mais son contrôleur écrit en dur les quatre types d’offre et transforme les secteurs et besoins saisis en texte libre en listes de chaînes. | Alimenter les formulaires depuis le paquet et le référentiel publié. Ajouter l’édition du questionnaire et de ses options. |
| `packages/numerimondes-offerings/` | Modèle `Offering`, types et relations, enums de taxonomie, validation, prix, règles partenaires, stockage SQLite des offres et devis, client d’API, cache partenaire et exemple de boutique. | En faire l’unique point de lecture et de validation métier. Aujourd’hui, `OfferingCatalog::all()` renvoie des tableaux. `Offering` valide les secteurs et besoins avec des enums puis conserve les chaînes. Il conserve aussi la ligne entière dans `attributes`, en plus des champs déjà extraits. |
| `app/` | Site public, design, contenus, projets, sélecteur, recommandations, shortlist, demandes, API partenaires et intégration CRM. `ServiceFitFlow` redéfinit les options de *Your journey*. `MarketFitRecommender` compare des codes en dur. `app/helpers.php` reconstruit des objets `Offering` pour calculer les prix. | Faire consommer à tous ces écrans la même offre typée et la même définition du questionnaire. Sortir des vues et du JavaScript les règles commerciales. |
| `storage/` et `scripts/` | SQLite contient les révisions, l’historique de publication, les devis figés et leurs règlements. Le script de migration lit encore un catalogue PHP complet dans `app/resources/data/studio/offerings.php`. | Garder la base comme autorité et retirer ce catalogue PHP après la reprise. Les devis émis et les révisions historiques sont des pièces d’historique à conserver. |

Ces constats sont visibles dans [le contrôleur Perfex](/home/yassine/Docs/_numerimondes.com-light/account/modules/nm_offerings/controllers/Nm_offerings.php:132), [le modèle Offering](/home/yassine/Docs/_numerimondes.com-light/packages/numerimondes-offerings/src/Catalog/Offering.php:15), [le lecteur du catalogue](/home/yassine/Docs/_numerimondes.com-light/packages/numerimondes-offerings/src/Catalog/OfferingCatalog.php) et [le sélecteur actuel](/home/yassine/Docs/_numerimondes.com-light/app/src/Studio/Presentation/ServiceFitFlow.php).

## 2. Où vivra chaque chose

| Élément | Propriétaire final |
|---|---|
| Offres, traductions, prix de base, relations, visibilité, références d’images | **SQLite**, édités dans **Perfex** |
| Les quatre étapes, leurs questions, les réponses possibles, leur ordre, leurs traductions et les critères utilisés pour recommander une offre | **SQLite**, édités et publiés avec les offres dans **Perfex** |
| Modèle typé, validation, chargement d’une révision, calcul des prix et classement des recommandations | **`packages/numerimondes-offerings`** |
| Écrans d’administration, permissions du personnel, formulaires d’édition, prévisualisation du brouillon et bouton Publier | **`account/modules/nm_offerings`** |
| Pages publiques, composition des sections, textes éditoriaux, photos, typographie, couleurs, mise en page et interactions | **`app/`** |
| Identité et droits des partenaires, session du visiteur, shortlist, transmission d’une demande au CRM | **Application Numerimondes**, qui utilise les opérations du paquet |
| Routage par fichiers, rendu, fichiers statiques, découverte des pages, sitemap et mécanisme générique de devise | **Webkernel / Simple Site** |
| Client utilisé par les partenaires pour lire leur catalogue et demander un devis | **`packages/numerimondes-offerings`**. Chaque partenaire reçoit la révision et les offres auxquelles il a droit. |

**Perfex et le site utiliseront la même base configurée et la même version du paquet.** Une publication validera puis activera ensemble les offres, le questionnaire et leurs références. Le visiteur ne pourra pas recevoir une nouvelle option avec un ancien catalogue.

## 3. Comment fonctionneront les enums et les quatre étapes

Il y a une décision technique à prendre clairement. **Une liste modifiable dans Perfex doit être définie dans SQLite.** Si chaque secteur est aussi un `case` écrit à la main en PHP, ajouter « Énergie solaire » oblige à modifier la base *et* le paquet. C’est précisément le doublon à supprimer.

Je propose donc ce modèle :

| Donnée | Représentation dans le paquet |
|---|---|
| Type d’offre, type de relation, visibilité, mode de facturation | **Enums PHP**. Une nouvelle valeur implique un comportement que le code doit savoir exécuter. Perfex construit ses choix à partir du paquet. |
| **Business profile**, **Industry**, **Business need** | **Références typées**. Une offre charge ses profils, ses secteurs et ses besoins à partir des identifiants de la révision. Un identifiant de besoin ne peut pas être utilisé comme secteur. |
| **Your journey** | **Étape contenant plusieurs questions**. Taille d’équipe, chiffre d’affaires, marge, propriété et découverte ont chacune leurs propres options. Une réponse appartient à une question précise. |
| Texte, libellé traduit, image d’une offre, montant, pourcentage | **Champs du modèle**. La valeur est saisie une fois. Les vues et l’API utilisent le même objet pour la lire. |

**Le parcours complet** sera défini une seule fois. Le premier écran, le récapitulatif, la validation du POST et le classement liront la même révision. Les champs facultatifs pourront rester vides. Le paquet distinguera les réponses qui influencent le classement de celles qui servent uniquement au suivi, comme la découverte de Numerimondes. Le navigateur recevra les résultats et s’occupera de l’interaction.

À la lecture, le paquet construira une `Offering` complète une seule fois. À l’écriture, il vérifiera les références, les traductions requises, les relations et les prix avant publication. Une option encore utilisée devra être remplacée sur les offres concernées ou retirée du questionnaire tout en restant lisible dans l’historique.

## 4. Ce que deviendra le site entier dans `app/`

| Partie du site | Résultat final |
|---|---|
| **Cadre commun et design** | `components-site/website` et `components-site/page` portent l’enveloppe commune. Thème, styles, polices, navigation, images, composants partagés et comportement responsive restent du ressort du site. Le CSS et le JS spécifiques à Services sont chargés sur les pages qui les utilisent. |
| **Accueil, À propos, Contact** | Pages éditoriales dans `resources/views/pages/`. Tout bloc qui cite un projet ou une offre récupère sa fiche par identifiant. Un prix, un statut ou une description commerciale affichés sur l’accueil proviennent du catalogue publié. |
| **Projets et réalisations** | Les quatre fiches actuelles — Caldezza, Feluqa, The Best Recruit et Virtual Assistant Asia — ont déjà leurs données dans `resources/data/studio/projects/`. Ces fiches restent la source éditoriale des projets. L’index, les cartes et le détail les partagent. Une seule vue de détail suffit pour les quatre URLs. Les liens vers des services stockent l’identifiant de l’offre. |
| **Capacités** | Les cinq fichiers de `resources/data/studio/capabilities/` sont à examiner champ par champ avec leurs consommateurs. Le contenu éditorial effectivement affiché reste dans le site. Les données commerciales se rattachent aux offres. Un fichier sans consommateur ni contenu à reprendre est retiré. |
| **Services** | `services/index.view.php` compose la page. `services/service-detail.view.php` affiche une offre. Le sélecteur rend les étapes fournies par le paquet. Filtres, recommandations et services associés réutilisent la carte d’offre. |
| **Shortlist, demande et confirmation** | La shortlist garde les identifiants sélectionnés. La page de demande récupère leurs fiches et leurs prix depuis le paquet. À l’envoi, le serveur valide, fige le devis et transmet la demande au CRM. La page de confirmation affiche le résultat. |
| **Confidentialité et politique tarifaire** | Les textes éditoriaux restent dans `resources/views/content/`, affichés par leurs pages actuelles. Les montants commerciaux qui doivent suivre le catalogue sont fournis par le paquet. |
| **PWA, assets, erreurs et référencement** | Le manifeste et le service worker restent des fichiers statiques. Simple Site sert les images depuis les dossiers des pages. Le sitemap et le flux sont produits depuis la découverte des pages et la révision publiée. Les sorties générées ont une seule chaîne de génération. |

Pour Services, voici **les fichiers cibles**. Chaque section commence par `section-`. Le détail a sa propre vue.

```text
services/
├── index.view.php
├── service-detail.view.php
├── inquiry.view.php
├── request-received.view.php
├── img/
└── inc/
    ├── section-hero-overview.inc.view.php
    ├── section-delivery-engines.inc.view.php
    ├── section-offerings-details.inc.view.php
    ├── catalogue/
    │   ├── section-service-catalogue.inc.view.php
    │   ├── service-filters.inc.view.php
    │   └── service-card.inc.view.php
    ├── personalization/
    │   └── section-service-recommendations.inc.view.php
    └── inquiry/
        ├── inquiry-offer-card.inc.view.php
        └── inquiry-selection-form.inc.view.php
```

Le regroupement des fichiers doit **préserver ce qui est visible aujourd’hui**. Par exemple, l’index Services inclut actuellement l’introduction et le sélecteur. Fusionner des fichiers ne doit pas faire apparaître soudainement les engagements ou les sections commerciales qui n’étaient pas affichés.

## 5. Ce qui disparaîtra

- Le catalogue PHP maintenu à côté de SQLite, les listes de secteurs et de besoins dupliquées, les options de *Your journey* dans `ServiceFitFlow` et les listes de types recopiées dans Perfex.
- Les comparaisons métier réparties entre `MarketFitRecommender`, le navigateur et les vues. Le paquet calcule. Le site affiche.
- La copie intégrale de l’offre dans `Offering::$attributes` après reprise de **tous** les champs utiles, notamment les conditions, les crédits, les relations, les livrables et les différentes formes de prix.
- Les appels d’une vue à `ServiceInquiryController` pour relire une sélection. La sélection appartient à la session du parcours. Les GET de pages passent par Simple Site. Les POST et l’API gardent des points d’entrée minces pour l’authentification, la validation de la requête et la réponse HTTP.
- Les chemins publics parasites. Le template `service-detail.view.php` doit servir `/services/{slug}` sans créer `/services/service-detail`. Les `.inc.view.php` ne doivent produire aucune URL. La page, le sitemap et les liens prennent leurs slugs dans la même révision.
- L’ancien format au moment de la bascule. **Une migration unique, puis un seul contrat** pour le site, Perfex et le client partenaire. Les anciens champs, alias, anciens lecteurs et chemins de secours sont supprimés. Un cache partenaire reste une copie en lecture seule d’une publication identifiée par sa révision.

## 6. Ordre d’exécution et critères de fin

1. **Faire l’inventaire de migration.** Partir des 58 enregistrements de la révision locale, comparer les champs avec le seed, les brouillons, les enums, le questionnaire, les données partenaires et les usages de chaque page. Identifier aussi les consommateurs de `html/`, des capacités et des scripts avant de retirer un fichier. Capturer le rendu desktop et mobile des pages actuelles comme référence visuelle.
2. **Finaliser le paquet et le schéma.** Définir les champs typés, les références, les règles de publication, le contrat partenaire et la migration. Vérifier que chaque champ existant a une destination. Garder les identifiants commerciaux et les liens nécessaires aux projets, devis et règlements.
3. **Brancher Perfex.** Éditer offres, taxonomies et questionnaire dans le brouillon. Prévisualiser, vérifier les relations, puis publier atomiquement. Une édition basée sur un brouillon dépassé doit être signalée avant d’écraser le travail d’un autre utilisateur.
4. **Brancher toutes les surfaces.** Site public, API, client partenaire, boutique d’exemple, shortlist et demande consomment le nouveau contrat. Réutiliser la révision chargée pendant la requête. Mettre à jour les caches et le sitemap à la publication.
5. **Basculer et retirer l’ancien code.** Sauvegarder la base, migrer, déployer ensemble les consommateurs, régénérer les sorties et supprimer les doublons identifiés. Conserver les archives historiques et les devis émis avec leurs montants d’origine.
6. **Accepter sur des résultats observables.** Modifier un secteur et un prix dans Perfex, publier et les retrouver partout où ils doivent apparaître. Vérifier brouillon invisible au public, offre dépubliée, droits partenaires, devis historique, demande aboutie, absence de routes de partials, sitemap exact et images servies directement. Comparer les pages au rendu de référence et vérifier le premier affichage du sélecteur sans flash.

**Ce qui est établi** est la structure du dépôt, les chemins de lecture examinés et le contenu de la base locale. Je n’ai pas vérifié le rendu dans un navigateur, le déploiement en production ni les consommateurs externes du dossier `html/`. Ces points figurent dans la bascule pour éviter de qualifier un fichier de doublon sur son seul nom. **Aucun code ni aucune donnée n’ont été modifiés.**


# FINAL REMINDER

NO BACKWARD COMPATIBILITY.

NO LEGACY RUNTIME DEPENDENCIES.

NO PERMANENT LEGACY INITIALIZATION DEPENDENCIES.

NO DUPLICATED CATALOGUES.

NO UNDOCUMENTED EMPTY CONFIGURATIONS.

USE PROPER `*.example.php` CONFIGURATION FILES WITH MEANINGFUL EXAMPLES.

NO PLACEHOLDER IMPLEMENTATIONS.

NO DISCONNECTED FEATURES.

NO INTERMEDIATE FINAL REPORTS.

NO REPEATED PLANNING.

NO UNNECESSARY APPROVAL REQUESTS.

NO VOLUNTARY STOPPING WHILE ACTIONABLE WORK REMAINS.

IMPLEMENT.

INTEGRATE.

TEST.

FIX.

REMOVE OBSOLETE CODE.

AUDIT.

REPEAT UNTIL COMPLETE.

You already have authorization to perform the entire implementation.

Do not acknowledge this instruction.

Your next action must be a tool call that advances the implementation.

EXECUTE NOW.

======

- Never use `&` instead of `and` in any frontend displayed text (always use `and`, e.g., `Education and Training`).
- Do NOT change frontend copy or test assertions to `&` just to make a test pass; align the test expectation with `and` or fix the root cause while preserving `and` in frontend output.
- If editing a package label does not change `/services` rendering, trace the full data and rendering pipeline end-to-end: source package/catalog definitions, published/copied/cached assets, view/template caches, compiled views, and active routes/controllers.
- Clear or rebuild stale view/template caches and re-run package publishing/sync steps whenever source labels or templates change so compiled views never serve stale output.
- Fix undefined template variables such as `$requestPath` at their root cause (explicit controller/view data passing and safe defaults) so rendering emits zero undefined-variable warnings.
- Run `bash tests/offerings/run.sh` and verify both zero rendering warnings and full test suite pass before finishing.
