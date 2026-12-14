# Import des expéditions FBA pour PrestaShop

[![CI](https://github.com/JD-DA/ps-fba-stock-import/actions/workflows/ci.yml/badge.svg)](https://github.com/JD-DA/ps-fba-stock-import/actions/workflows/ci.yml)

Module PrestaShop (1.7, 8 et 9) qui retire du stock de la boutique les quantités envoyées chez Amazon FBA, à partir du fichier d'expédition téléchargé depuis Seller Central.

## État d'avancement

- [x] **Étape 1** : socle du module, lecture des fichiers CSV/TSV, page d'import avec aperçu
- [x] **Étape 2** : correspondance des SKU avec les références produits, mémoire des associations
- [x] **Étape 3** : écran de validation, mouvements de stock, historique, protection contre le double import
- [x] **Étape 4** : testé sur PrestaShop 1.7.8.11, 8.2.x et 9.0.2, zip de livraison et [notice](docs/notice.md)
- [x] **1.1.0** : onglet **Aide** dans le module (étapes illustrées, boutons, FAQ) et la même aide en [.docx](docs/aide-expeditions-fba.docx) importable dans Outline

## Fonctionnement

La page **Catalogue > Expéditions FBA** a quatre onglets :

1. **Nouvel import** : envoi du fichier. Une expédition « à valider » est créée, le stock n'est pas encore touché.
2. **Historique des expéditions** : toutes les expéditions, à valider ou validées, avec leur détail.
3. **Associations SKU** : les correspondances SKU Amazon → produit mémorisées, modifiables à tout moment.
4. **Aide** : mode d'emploi illustré et questions fréquentes.

Pour chaque SKU, le produit est cherché dans cet ordre : association mémorisée, référence de déclinaison,
référence de produit sans déclinaison, puis EAN13. Un SKU introuvable (ou ambigu) doit être associé à la main
(recherche par nom, référence ou EAN) ou ignoré ; le choix est mémorisé pour les imports suivants.
Toute association peut être changée sur l'écran de l'expédition, par exemple si le produit n'est plus disponible.

Chaque ligne affiche le même widget que la fiche produit : stock actuel → stock après, et un champ
« Ajouter ou retirer des articles » prérempli avec la quantité expédiée (modifiable).

À la validation, chaque ligne est enregistrée comme **mouvement de stock** avec le motif « Envoi Amazon FBA »
(visible dans Catalogue > Stocks > Mouvements), et le numéro du mouvement est rattaché à la ligne de l'expédition.
Une expédition déjà validée ne peut pas être importée une seconde fois.

## Formats acceptés

Le lecteur (`classes/FbaShipmentParser.php`) détecte seul :

- le séparateur (tabulation, virgule, point-virgule), le BOM et l'encodage (UTF-8 ou Windows-1252) ;
- le bloc d'informations en tête de fichier (numéro et nom de l'expédition) ;
- la colonne SKU (`SKU vendeur`, `SKU`, `Merchant SKU`…) et la colonne quantité (`Unités expédiées`, `Nombre total d'unités`, `Shipped`, `Quantity`…) ;
- la fin du tableau (le bloc « cartons » des CSV est ignoré).

Les SKU en double sont additionnés, et un avertissement s'affiche si le total lu diffère du total annoncé par Amazon.

## Installation

```sh
./build.sh   # crée build/fbastockimport.zip
```

Puis, dans le back-office : **Modules > Gestionnaire de modules > Installer un module**, et choisir le zip. La page se trouve ensuite dans **Catalogue > Expéditions FBA**.

## Documentation

L'aide a une source unique, `tools/help_content.py`. La commande `python3 tools/build_help.py`
(python-docx requis) régénère à la fois `views/templates/admin/help.tpl` (onglet Aide) et
`docs/aide-expeditions-fba.docx`. Les captures sont dans `views/img/help/`.

## Intégration continue

Le workflow `.github/workflows/ci.yml` s'exécute à chaque push et pull request :

- syntaxe PHP et tests du lecteur sous PHP 7.1, 7.4, 8.1 et 8.3, syntaxe JavaScript ;
- installation réelle du module sur PrestaShop 1.7.8, 8.2 et 9.0 (Docker), tests d'intégration
  (`tests/ci/smoke.php`), puis désinstallation et réinstallation ;
- construction du zip, disponible en artefact.

Pour publier une version : mettre à jour `$this->version` dans `fbastockimport.php`, puis pousser un tag
`vX.Y.Z` identique. Le zip est alors joint automatiquement à la release GitHub.

## Tests

```sh
php tests/ParserTest.php
```

Les fichiers d'exemple sont dans `tests/fixtures/`.
