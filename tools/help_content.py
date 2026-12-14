# -*- coding: utf-8 -*-
"""
Contenu de l'aide du module, source unique pour :
  - l'onglet « Aide » du back-office (views/templates/admin/help.tpl)
  - le document Word à importer dans Outline (docs/aide-expeditions-fba.docx)
Régénérer avec : python3 tools/build_help.py

Blocs : ("h2", titre, ancre) ("h3", titre) ("p", texte) ("steps", [..]) ("list", [..])
        ("img", fichier, légende) ("table", [en-têtes], [[cellules], ..]) ("note", texte)
        ("faq", [(question, réponse), ..])
Dans les textes, **gras** est accepté.
"""

TITLE = "Aide : import des expéditions Amazon FBA"

INTRO = (
    "Ce module retire de votre stock PrestaShop les articles que vous envoyez chez Amazon FBA, "
    "à partir du fichier d'expédition téléchargé depuis Seller Central. Chaque retrait est enregistré "
    "comme **mouvement de stock** « Envoi Amazon FBA » et rattaché à son expédition, ce qui vous permet "
    "de retrouver à tout moment ce qui a été envoyé et quand."
)

SECTIONS = [
    ("h2", "Les onglets du module", "onglets"),
    ("p", "La page **Catalogue > Expéditions FBA** est organisée en quatre onglets :"),
    ("img", "nav.jpg", "Les onglets du module"),
    ("table", ["Onglet", "Usage"], [
        ["**Nouvel import**", "Envoyer un fichier d'expédition et voir les dernières expéditions."],
        ["**Historique des expéditions**", "Toutes les expéditions importées, à valider ou validées, avec leur détail."],
        ["**Associations SKU**", "Les correspondances SKU Amazon → produit PrestaShop mémorisées, modifiables à tout moment."],
        ["**Aide**", "Cette page."],
    ]),

    ("h2", "1. Importer une expédition", "importer"),
    ("steps", [
        "Dans Seller Central, ouvrez votre envoi (**Envoyer à Amazon**) et téléchargez la liste des articles au format **CSV** ou **TSV**.",
        "Dans PrestaShop, ouvrez **Catalogue > Expéditions FBA**, onglet **Nouvel import**.",
        "Déposez le fichier dans la zone en pointillés, ou cliquez dessus pour le choisir.",
        "Cliquez sur **Lire le fichier**.",
    ]),
    ("img", "import.jpg", "L'onglet Nouvel import"),
    ("note", "L'import **ne modifie pas le stock**. Il crée une expédition au statut **À valider** que vous vérifiez avant de valider. "
             "Les deux formats d'Amazon sont reconnus (liste simple ou liste par carton), en français comme en anglais, jusqu'à 5 Mo."),

    ("h2", "2. Lire l'écran de l'expédition", "expedition"),
    ("p", "L'en-tête rappelle le numéro de l'expédition (FBA…), son nom, le fichier importé, et donne un récapitulatif mis à jour en direct :"),
    ("img", "shipment-top.jpg", "En-tête et récapitulatif d'une expédition à valider"),
    ("table", ["Indicateur", "Signification"], [
        ["**SKU dans le fichier**", "Nombre de lignes lues dans le fichier Amazon."],
        ["**associés**", "Lignes reliées à un produit PrestaShop : leur stock sera modifié."],
        ["**ignorés**", "Lignes volontairement écartées : leur stock ne sera pas modifié."],
        ["**à associer**", "Lignes sans produit (en rouge). Elles bloquent la validation tant qu'elles ne sont pas associées ou ignorées."],
        ["**unités à retirer du stock**", "Total qui sera retiré, comparé au total d'unités du fichier."],
    ]),
    ("p", "Chaque ligne du fichier occupe une ligne du tableau :"),
    ("img", "lines.jpg", "Les lignes d'une expédition"),
    ("table", ["Colonne", "Contenu"], [
        ["**Produit PrestaShop**", "Vignette, nom, déclinaison et référence du produit associé, avec la façon dont il a été trouvé (voir ci-dessous)."],
        ["**Article Amazon**", "SKU vendeur, titre Amazon, ASIN et EAN tels qu'ils figurent dans le fichier."],
        ["**Expédié**", "Quantité envoyée chez Amazon selon le fichier."],
        ["**Stock**", "Le widget de quantité : stock actuel → stock après validation, et la quantité retirée."],
    ]),
    ("h3", "Comment le produit a été trouvé"),
    ("table", ["Étiquette", "Signification"], [
        ["**Même référence**", "Le SKU Amazon est identique à la référence du produit ou de la déclinaison."],
        ["**Mémorisé**", "Association que vous avez choisie lors d'un import précédent."],
        ["**Trouvé par EAN**", "Le code EAN du fichier correspond à celui du produit. À vérifier d'un coup d'œil."],
        ["**Choisi à la main**", "Association que vous venez de choisir sur cet écran."],
        ["**Aucun produit trouvé**", "Ligne en rouge : à associer ou à ignorer."],
        ["**SKU ignoré**", "La ligne ne modifiera pas le stock."],
    ]),

    ("h2", "3. Associer un SKU introuvable", "associer"),
    ("p", "Sur une ligne en rouge, un champ de recherche est déjà ouvert :"),
    ("steps", [
        "Tapez quelques lettres du **nom**, de la **référence** ou l'**EAN** du produit.",
        "Cliquez sur le bon article dans la liste : chaque résultat affiche sa vignette, sa déclinaison, sa référence et son stock.",
        "La ligne passe en **Choisi à la main** et le widget de stock se met à jour.",
    ]),
    ("img", "search.jpg", "Recherche d'un produit pour un SKU introuvable"),
    ("p", "Si l'article n'est pas vendu sur la boutique, cliquez sur **Ignorer** : la ligne est grisée et le stock ne sera pas modifié."),
    ("img", "line-ignored.jpg", "Une ligne ignorée"),
    ("note", "Votre choix est **mémorisé** : au prochain import, ce SKU sera associé (ou ignoré) automatiquement. "
             "Vous pouvez aussi utiliser **Changer de produit** sur une ligne déjà reconnue, par exemple si le produit n'est plus disponible."),

    ("h2", "4. Ajuster une quantité", "quantite"),
    ("p", "Le champ **Ajouter ou retirer des articles** est prérempli avec la quantité expédiée, en négatif (par exemple **-30**). "
          "Modifiez-le si l'envoi réel diffère du fichier : le stock après validation se recalcule immédiatement."),
    ("img", "widget.jpg", "Le widget de stock : 120 en stock, 25 retirés, 95 après validation"),
    ("list", [
        "Le chiffre de gauche est le **stock actuel** de la boutique.",
        "Le chiffre encadré est le **stock après validation**. Il passe en rouge s'il devient négatif.",
        "Une valeur positive ajoute du stock, une valeur négative en retire, 0 ne change rien.",
    ]),
    ("note", "Une quantité modifiée n'est enregistrée qu'à la validation. Si vous quittez la page avant, le champ reprend la quantité du fichier."),

    ("h2", "5. Valider l'expédition", "valider"),
    ("p", "Tant qu'il reste des lignes à associer, le bouton de validation est désactivé et le nombre de lignes restantes est indiqué :"),
    ("img", "footer-blocked.jpg", "Validation bloquée : un SKU reste à associer"),
    ("p", "Une fois toutes les lignes associées ou ignorées, cliquez sur **Valider et mettre à jour le stock**, puis confirmez."),
    ("img", "footer-ready.jpg", "Validation possible"),
    ("p", "Le stock est mis à jour et l'expédition passe au statut **Validée**. Pour chaque ligne, vous voyez le stock avant et après, "
          "la quantité retirée et le numéro du **mouvement de stock** créé :"),
    ("img", "done.jpg", "Une expédition validée"),
    ("note", "Une expédition validée ne peut plus être modifiée, et le même fichier ne peut pas être réimporté : "
             "le stock ne peut donc pas être retiré deux fois."),

    ("h2", "6. Retrouver les mouvements dans PrestaShop", "mouvements"),
    ("p", "Les retraits apparaissent aussi dans **Catalogue > Stocks > Mouvements**, avec le type **Envoi Amazon FBA**, la date et l'employé :"),
    ("img", "native.jpg", "Les mouvements « Envoi Amazon FBA » dans la gestion de stock de PrestaShop"),

    ("h2", "7. Historique des expéditions", "historique"),
    ("p", "L'onglet **Historique des expéditions** liste toutes les expéditions, les plus récentes en premier :"),
    ("img", "history.jpg", "L'historique des expéditions"),
    ("list", [
        "**Détail** ouvre une expédition validée : stock avant/après et mouvement de chaque ligne.",
        "**Continuer** reprend une expédition **À valider**, par exemple après avoir fermé l'onglet. Les associations déjà choisies sont conservées.",
    ]),

    ("h2", "8. Associations SKU", "associations"),
    ("p", "L'onglet **Associations SKU** regroupe toutes les correspondances mémorisées :"),
    ("img", "mappings.jpg", "Les associations SKU mémorisées"),
    ("list", [
        "**Nouveau SKU** : saisissez un SKU Amazon, puis choisissez son produit ou ignorez-le, avant même de l'importer.",
        "**Changer de produit** : associe le SKU à un autre article (produit remplacé, déclinaison épuisée…).",
        "**Ignorer** : le SKU ne modifiera plus le stock lors des prochains imports.",
        "**Supprimer** : oublie l'association. Au prochain import, le SKU sera de nouveau recherché par référence puis par EAN.",
        "**Filtrer par SKU** : retrouve une association dans une longue liste.",
    ]),

    ("h2", "Récapitulatif des boutons", "boutons"),
    ("table", ["Bouton", "Où", "Effet"], [
        ["**Lire le fichier**", "Nouvel import", "Lit le fichier et crée une expédition à valider. Le stock n'est pas modifié."],
        ["**Changer de produit**", "Expédition, Associations", "Ouvre la recherche pour associer le SKU à un autre produit. Le choix est mémorisé."],
        ["**Ignorer**", "Expédition, Associations", "Le SKU ne modifie pas le stock. Le choix est mémorisé."],
        ["**Valider et mettre à jour le stock**", "Expédition", "Retire les quantités, crée les mouvements de stock et verrouille l'expédition."],
        ["**Supprimer le brouillon**", "Expédition à valider", "Supprime l'expédition non validée. Le stock n'a pas été modifié."],
        ["**Continuer**", "Historique", "Reprend une expédition à valider."],
        ["**Détail**", "Historique", "Affiche une expédition validée."],
        ["**Supprimer**", "Associations", "Oublie une association mémorisée."],
    ]),

    ("h2", "Questions fréquentes", "faq"),
    ("faq", [
        ("Puis-je importer un fichier sans modifier le stock ?",
         "Oui. L'import crée seulement une expédition **À valider**. Le stock n'est modifié qu'au clic sur **Valider et mettre à jour le stock**."),
        ("J'ai fermé l'onglet avant de valider. Ai-je perdu mon travail ?",
         "Non. L'expédition reste **À valider** dans l'historique, avec les associations déjà choisies. Cliquez sur **Continuer** pour la reprendre. "
         "Seules les quantités modifiées à la main sont à ressaisir."),
        ("Que se passe-t-il si j'importe deux fois le même fichier ?",
         "Si l'expédition est déjà validée, l'import est refusé et rien n'est retiré une seconde fois. "
         "Si elle est encore à valider, le nouvel import remplace l'ancien brouillon."),
        ("Un SKU correspond à un produit à déclinaisons.",
         "Associez-le à la déclinaison précise (taille, couleur…). Le produit parent n'est pas proposé, car son stock est la somme de ses déclinaisons."),
        ("Le produit trouvé n'est pas le bon.",
         "Cliquez sur **Changer de produit** sur la ligne et choisissez le bon article : la correction est mémorisée pour les prochains imports."),
        ("Le stock après validation est en rouge.",
         "Le stock deviendrait négatif : la boutique n'a pas assez d'articles selon PrestaShop. Vérifiez la quantité ou corrigez d'abord le stock du produit. "
         "La validation reste possible."),
        ("Le fichier est refusé.",
         "Vérifiez qu'il s'agit bien du CSV ou TSV téléchargé depuis Seller Central (et non du PDF des étiquettes) et qu'il fait moins de 5 Mo."),
        ("Le nombre d'unités lu ne correspond pas au fichier.",
         "Un avertissement s'affiche après l'import si le total lu diffère du total annoncé par Amazon, ou si un SKU apparaît plusieurs fois (les quantités sont alors additionnées)."),
        ("Je me suis trompé dans une validation.",
         "Une expédition validée ne peut pas être annulée. Corrigez le stock depuis la fiche produit : la correction apparaîtra à côté du mouvement « Envoi Amazon FBA »."),
        ("Que se passe-t-il si je désinstalle le module ?",
         "L'historique des expéditions et les associations mémorisées sont supprimés. Les mouvements de stock et le motif « Envoi Amazon FBA » sont conservés."),
    ]),
]
