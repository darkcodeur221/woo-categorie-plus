# Woo Catégorie Plus

Widgets **Elementor** (glisser-déposer) pour **WooCommerce** : présentations modernes de catégories et de produits façon grandes boutiques de mode en ligne, avec prix stylisés, périodes de promotion, comptes à rebours et **défilement infini**.

## Direction artistique « Atelier »

Une ambiance de boutique éditoriale unique : fond crème chaud, titres en serif italique soulignés d'un trait ondulé, accents dégradés « aurore » (corail → rose → violet), vignettes pastel, badges de réduction en forme de tampon, colonnes numérotées 01 / 02 / 03, onglets avec indicateur glissant et Vente Flash « de nuit » avec lueurs et tuiles de compte à rebours.

Chaque widget a, dans l'onglet **Style → Ambiance** :
- **Ambiance** : *Atelier* (par défaut), *Nuit* (sombre et lumineux) ou *Minimal* (sobre et plat) ;
- **Couleur d'accent** et **couleur secondaire** ;
- **Dégradé des badges** : Aurore, Coucher de soleil, Océan, Jardin, Encre ou couleur unie ;
- **Police des titres** (n'importe quelle police Elementor / Google Fonts).

La grille de catégories propose aussi la forme **« Galet organique »** et les **teintes pastel** automatiques (une couleur par vignette).

## Les 7 widgets

Dans Elementor, catégorie **« Woo Catégorie Plus »** :

| Widget | Ce qu'il fait |
| --- | --- |
| **Grille de catégories** | Vignettes rondes / très arrondies / carrées + nom, en grille ou en carrousel paginé sur 1 à 4 lignes (flèches, points), badges (« Nouveau », « -30% »), nombre de produits. |
| **Barre de catégories** | Les noms de plusieurs catégories en pastilles, contour, soulignées ou avec miniature ; défilement horizontal, catégorie courante mise en évidence. |
| **Colonnes de catégories** | Présentation en colonnes : *Carte* (image + infos), *Image plein cadre* (dégradé + texte) ou *Mosaïque* (2×2 produits avec prix). Sous-catégories en pastilles, aperçu de produits, bouton, couleur d'accent par colonne. |
| **Boîte produits** | Encadré « Prix Mini » / « Tendances » : titre avec icône, lien, produits avec prix (gros entier + petites décimales), ligne « 20% DE RÉDUCTION » ou « #Étiquette », période de promotion avec compte à rebours. |
| **Vente Flash** | Bandeau dégradé, compte à rebours (dates personnalisées **ou** fin de promo WooCommerce la plus proche), badge -X%, prix barré, barre « X vendus ». |
| **Onglets de catégories** | Les noms de plusieurs catégories en onglets ; chaque onglet affiche ses produits. Les onglets cachés se chargent à la demande. |
| **Flux produits** | Grille « Pour vous » avec **défilement infini** (ou bouton « Voir plus ») et filtres par catégorie sans rechargement de page. |

### Fonctions communes aux widgets produits
- **Sources** : nouveautés, en promotion, mis en avant, meilleures ventes, mieux notés, sélection manuelle (IDs) — filtre par catégories, exclusions, tri, masquer les ruptures, repli automatique sur les nouveautés si la source est vide.
- **Mise en page** : grille ou carrousel, colonnes responsives (valeurs décimales possibles, ex. 2.5 pour laisser deviner la carte suivante).
- **Défilement infini** : automatique, bouton « Voir plus », ou désactivé ; limite du nombre de chargements ; message de fin. En carrousel, la suite se charge en arrivant au bout.
- **Carte produit** : 2ᵉ image au survol, nom, prix, prix barré, symbole monétaire personnalisé (ex. `CA$`, `FCFA`), ligne sous le prix (réduction, #étiquette, catégorie, stock faible, texte), badge de réduction, bouton panier AJAX, compte à rebours de la promo du produit, barre « vendus ».
- **Période de promotion** : début / fin, compte à rebours, et hors période : masquer le widget, teaser « Commence dans… » ou toujours afficher.

## Optimisations
- CSS et JS chargés **uniquement** sur les pages qui utilisent un widget (dépendances Elementor), JS **sans jQuery** (~5 Ko compressé) chargé en `defer`.
- Requêtes produits légères (`fields => ids`, `no_found_rows`) **mises en cache** (transients invalidés automatiquement par WooCommerce à chaque modification de produit) ; posts, métas et termes préchargés en une seule passe.
- Pagination « limit + 1 » (aucun `COUNT(*)` coûteux) ; ordre aléatoire avec graine pour éviter les doublons entre pages.
- Défilement infini via l'endpoint **`wc-ajax`** de WooCommerce (bien plus rapide qu'`admin-ajax.php`) en GET, configuration **signée HMAC** (impossible de la détourner).
- `IntersectionObserver`, un **seul** minuteur partagé pour tous les comptes à rebours, squelettes de chargement, images `srcset` + `loading="lazy"` + `aspect-ratio` (pas de décalage de mise en page), icônes SVG inline (aucune police à charger).
- Compatible HPOS, `prefers-reduced-motion`, navigation clavier des onglets.

## Installation
1. Télécharger le ZIP du dépôt (ou le fichier `woo-categorie-plus.zip`), puis **Extensions → Ajouter → Téléverser**.
2. Activer **WooCommerce**, **Elementor** puis **Woo Catégorie Plus**.
3. Dans Elementor, chercher la catégorie **Woo Catégorie Plus** et glisser un widget.

Prérequis : WordPress 6.0+, PHP 7.4+, WooCommerce 6.0+, Elementor 3.5+.

> Astuce : pour la grille de catégories, ajoutez une image à chaque catégorie (**Produits → Catégories**). Des PNG détourés avec l'option « Contenir » donnent le rendu le plus élégant.

## Démo hors WordPress
`demo/index.html` affiche tous les widgets avec le vrai CSS/JS du plugin et un faux serveur AJAX (ouvrir via un petit serveur local, ex. `python -m http.server`). Ce dossier n'est pas nécessaire en production.

## Pour les développeurs
- Filtre `wcp_product_query_args` : modifier la requête `WP_Query` des produits.
- Filtre `wcp_product_card_html` : modifier le HTML d'une carte produit.
- Évènement jQuery `wcp:products-loaded` sur `document.body` après chaque chargement AJAX ; `window.wcpInit(element)` pour initialiser du contenu injecté.

Licence : GPL-2.0-or-later.
