# Notice : module « Import des expéditions FBA »

Ce module retire de votre stock PrestaShop les articles que vous envoyez chez Amazon FBA, à partir du fichier d'expédition téléchargé depuis Seller Central. Chaque retrait est enregistré comme mouvement de stock et rattaché à son expédition.

Compatible avec PrestaShop 1.7.8, 8 et 9.

## 1. Installation

1. Dans le back-office, ouvrez **Modules > Gestionnaire de modules**.
2. Cliquez sur **Installer un module** et choisissez le fichier `fbastockimport-1.0.0.zip`.
3. Une fois le module installé, la page **Catalogue > Expéditions FBA** apparaît dans le menu.

L'installation crée un motif de mouvement de stock **« Envoi Amazon FBA »**. Il permet de retrouver ces retraits dans **Catalogue > Stocks > Mouvements**.

## 2. Importer une expédition

1. Dans Seller Central, ouvrez votre envoi (Envoyer à Amazon) et téléchargez la liste des articles au format **CSV** ou **TSV**. Les deux formats d'Amazon sont reconnus (liste simple ou liste par carton), en français comme en anglais.
2. Dans **Catalogue > Expéditions FBA**, onglet **Nouvel import**, déposez le fichier puis cliquez sur **Lire le fichier**.
3. L'expédition s'ouvre avec le statut **À valider**. À ce stade, le stock n'est pas encore modifié.

## 3. Vérifier les associations

Pour chaque ligne, le module cherche le produit PrestaShop correspondant au SKU Amazon, dans cet ordre :

| Étiquette | Signification |
|---|---|
| **Mémorisé** | Association que vous avez déjà choisie lors d'un import précédent |
| **Même référence** | Le SKU Amazon est identique à la référence du produit ou de la déclinaison |
| **Trouvé par EAN** | Le code EAN du fichier correspond à celui du produit (à vérifier) |
| **Choisi à la main** | Association que vous venez de choisir |

Les lignes en rouge (**Aucun produit trouvé**) doivent être traitées avant la validation :

- **Changer de produit** : recherchez le bon article par nom, référence ou EAN, puis cliquez dessus.
- **Ignorer** : le SKU ne modifiera pas le stock (article qui n'est pas vendu sur la boutique, par exemple).

Votre choix est **mémorisé** : au prochain import, ce SKU sera associé automatiquement. Vous pouvez aussi changer l'association d'une ligne déjà reconnue, par exemple si le produit n'est plus disponible.

## 4. Ajuster les quantités et valider

Chaque ligne affiche le widget de stock : **stock actuel → stock après**, et le champ **Ajouter ou retirer des articles**, prérempli avec la quantité expédiée (par exemple `-30`). Vous pouvez modifier cette valeur si l'envoi réel diffère du fichier. Le stock après validation passe en rouge s'il devient négatif.

Le récapitulatif en haut de page indique le nombre de SKU associés, ignorés, restant à associer, et le total d'unités à retirer.

Cliquez sur **Valider et mettre à jour le stock**. Chaque ligne crée alors un mouvement de stock « Envoi Amazon FBA », et son numéro apparaît dans la colonne **Mouvement** de l'expédition.

## 5. Historique et associations

- **Historique des expéditions** : toutes les expéditions importées, avec leur date, l'employé qui les a validées et le nombre d'unités retirées. Cliquez sur **Détail** pour revoir le stock avant et après chaque ligne. Un brouillon peut être repris (**Continuer**) ou supprimé.
- **Associations SKU** : la liste des correspondances mémorisées. Vous pouvez en ajouter, les changer, les passer en « ignoré » ou les supprimer. Un SKU supprimé de cette liste sera de nouveau recherché par référence au prochain import.

## Questions fréquentes

**J'ai importé deux fois le même fichier.**
Le module le détecte grâce au numéro d'expédition (FBA…) : une expédition déjà validée ne peut pas retirer le stock une seconde fois.

**Un SKU correspond à un produit à déclinaisons.**
Associez-le à la déclinaison précise (taille, couleur…). Le produit parent n'est pas proposé, car son stock est la somme de ses déclinaisons.

**Le fichier est refusé.**
Vérifiez qu'il s'agit bien du CSV ou TSV téléchargé depuis Seller Central (pas du PDF des étiquettes) et qu'il fait moins de 5 Mo.

**Je me suis trompé dans une validation.**
Le module ne permet pas d'annuler une expédition validée. Corrigez le stock depuis la fiche produit : le mouvement de correction apparaîtra à côté du mouvement « Envoi Amazon FBA ».

**Que se passe-t-il si je désinstalle le module ?**
L'historique des expéditions et les associations mémorisées sont supprimés. Les mouvements de stock et le motif « Envoi Amazon FBA » sont conservés.
