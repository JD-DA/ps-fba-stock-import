# Import des expéditions FBA pour PrestaShop

Module PrestaShop (1.7, 8 et 9) qui retire du stock de la boutique les quantités envoyées chez Amazon FBA, à partir du fichier d'expédition téléchargé depuis Seller Central.

## État d'avancement

- [x] **Étape 1** : socle du module, lecture des fichiers CSV/TSV, page d'import avec aperçu
- [ ] **Étape 2** : correspondance des SKU avec les références produits, mémoire des associations
- [ ] **Étape 3** : écran de validation, retrait du stock, historique, protection contre le double import
- [ ] **Étape 4** : tests sur PrestaShop 1.7, 8 et 9, zip de livraison et notice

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

Puis, dans le back-office : **Modules > Gestionnaire de modules > Installer un module**, et choisir le zip. La page se trouve ensuite dans **Catalogue > Import expédition FBA**.

## Tests

```sh
php tests/ParserTest.php
```

Les fichiers d'exemple sont dans `tests/fixtures/`.
