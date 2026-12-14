{* Fichier généré par tools/build_help.py : modifiez tools/help_content.py puis régénérez. *}
<div class="panel fba-panel fba-help-page">
  <div class="fba-header"><div>
    <div class="fba-kicker">Documentation</div>
    <div class="fba-title-ref">Aide : import des expéditions Amazon FBA</div>
    <div class="fba-subtitle">Ce module retire de votre stock PrestaShop les articles que vous envoyez chez Amazon FBA, à partir du fichier d'expédition téléchargé depuis Seller Central. Chaque retrait est enregistré comme <strong>mouvement de stock</strong> « Envoi Amazon FBA » et rattaché à son expédition, ce qui vous permet de retrouver à tout moment ce qui a été envoyé et quand.</div>
  </div></div>
  <div class="fba-help-layout">
    <nav class="fba-help-toc"><div class="fba-kicker">Sommaire</div><ul>
      <li><a href="#fba-help-onglets">Les onglets du module</a></li>
      <li><a href="#fba-help-importer">1. Importer une expédition</a></li>
      <li><a href="#fba-help-expedition">2. Lire l'écran de l'expédition</a></li>
      <li><a href="#fba-help-associer">3. Associer un SKU introuvable</a></li>
      <li><a href="#fba-help-quantite">4. Ajuster une quantité</a></li>
      <li><a href="#fba-help-valider">5. Valider l'expédition</a></li>
      <li><a href="#fba-help-mouvements">6. Retrouver les mouvements dans PrestaShop</a></li>
      <li><a href="#fba-help-historique">7. Historique des expéditions</a></li>
      <li><a href="#fba-help-associations">8. Associations SKU</a></li>
      <li><a href="#fba-help-boutons">Récapitulatif des boutons</a></li>
      <li><a href="#fba-help-faq">Questions fréquentes</a></li>
    </ul></nav>
    <div class="fba-help-content">
      <h3 class="fba-help-h2" id="fba-help-onglets">Les onglets du module</h3>
      <p>La page <strong>Catalogue &gt; Expéditions FBA</strong> est organisée en quatre onglets :</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}nav.jpg" alt="Les onglets du module" loading="lazy" style="max-width:655px">
        <figcaption>Les onglets du module</figcaption>
      </figure>
      <table class="fba-help-table"><thead><tr>
<th>Onglet</th><th>Usage</th>
      </tr></thead><tbody>
        <tr><td><strong>Nouvel import</strong></td><td>Envoyer un fichier d'expédition et voir les dernières expéditions.</td></tr>
        <tr><td><strong>Historique des expéditions</strong></td><td>Toutes les expéditions importées, à valider ou validées, avec leur détail.</td></tr>
        <tr><td><strong>Associations SKU</strong></td><td>Les correspondances SKU Amazon → produit PrestaShop mémorisées, modifiables à tout moment.</td></tr>
        <tr><td><strong>Aide</strong></td><td>Cette page.</td></tr>
      </tbody></table>
      <h3 class="fba-help-h2" id="fba-help-importer">1. Importer une expédition</h3>
      <ol class="fba-help-steps">
        <li>Dans Seller Central, ouvrez votre envoi (<strong>Envoyer à Amazon</strong>) et téléchargez la liste des articles au format <strong>CSV</strong> ou <strong>TSV</strong>.</li>
        <li>Dans PrestaShop, ouvrez <strong>Catalogue &gt; Expéditions FBA</strong>, onglet <strong>Nouvel import</strong>.</li>
        <li>Déposez le fichier dans la zone en pointillés, ou cliquez dessus pour le choisir.</li>
        <li>Cliquez sur <strong>Lire le fichier</strong>.</li>
      </ol>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}import.jpg" alt="L&#x27;onglet Nouvel import" loading="lazy">
        <figcaption>L'onglet Nouvel import</figcaption>
      </figure>
      <p class="fba-help"><i class="icon-info-circle"></i> L'import <strong>ne modifie pas le stock</strong>. Il crée une expédition au statut <strong>À valider</strong> que vous vérifiez avant de valider. Les deux formats d'Amazon sont reconnus (liste simple ou liste par carton), en français comme en anglais, jusqu'à 5 Mo.</p>
      <h3 class="fba-help-h2" id="fba-help-expedition">2. Lire l'écran de l'expédition</h3>
      <p>L'en-tête rappelle le numéro de l'expédition (FBA…), son nom, le fichier importé, et donne un récapitulatif mis à jour en direct :</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}shipment-top.jpg" alt="En-tête et récapitulatif d&#x27;une expédition à valider" loading="lazy">
        <figcaption>En-tête et récapitulatif d'une expédition à valider</figcaption>
      </figure>
      <table class="fba-help-table"><thead><tr>
<th>Indicateur</th><th>Signification</th>
      </tr></thead><tbody>
        <tr><td><strong>SKU dans le fichier</strong></td><td>Nombre de lignes lues dans le fichier Amazon.</td></tr>
        <tr><td><strong>associés</strong></td><td>Lignes reliées à un produit PrestaShop : leur stock sera modifié.</td></tr>
        <tr><td><strong>ignorés</strong></td><td>Lignes volontairement écartées : leur stock ne sera pas modifié.</td></tr>
        <tr><td><strong>à associer</strong></td><td>Lignes sans produit (en rouge). Elles bloquent la validation tant qu'elles ne sont pas associées ou ignorées.</td></tr>
        <tr><td><strong>unités à retirer du stock</strong></td><td>Total qui sera retiré, comparé au total d'unités du fichier.</td></tr>
      </tbody></table>
      <p>Chaque ligne du fichier occupe une ligne du tableau :</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}lines.jpg" alt="Les lignes d&#x27;une expédition" loading="lazy">
        <figcaption>Les lignes d'une expédition</figcaption>
      </figure>
      <table class="fba-help-table"><thead><tr>
<th>Colonne</th><th>Contenu</th>
      </tr></thead><tbody>
        <tr><td><strong>Produit PrestaShop</strong></td><td>Vignette, nom, déclinaison et référence du produit associé, avec la façon dont il a été trouvé (voir ci-dessous).</td></tr>
        <tr><td><strong>Article Amazon</strong></td><td>SKU vendeur, titre Amazon, ASIN et EAN tels qu'ils figurent dans le fichier.</td></tr>
        <tr><td><strong>Expédié</strong></td><td>Quantité envoyée chez Amazon selon le fichier.</td></tr>
        <tr><td><strong>Stock</strong></td><td>Le widget de quantité : stock actuel → stock après validation, et la quantité retirée.</td></tr>
      </tbody></table>
      <h4 class="fba-help-h3">Comment le produit a été trouvé</h4>
      <table class="fba-help-table"><thead><tr>
<th>Étiquette</th><th>Signification</th>
      </tr></thead><tbody>
        <tr><td><strong>Même référence</strong></td><td>Le SKU Amazon est identique à la référence du produit ou de la déclinaison.</td></tr>
        <tr><td><strong>Mémorisé</strong></td><td>Association que vous avez choisie lors d'un import précédent.</td></tr>
        <tr><td><strong>Trouvé par EAN</strong></td><td>Le code EAN du fichier correspond à celui du produit. À vérifier d'un coup d'œil.</td></tr>
        <tr><td><strong>Choisi à la main</strong></td><td>Association que vous venez de choisir sur cet écran.</td></tr>
        <tr><td><strong>Aucun produit trouvé</strong></td><td>Ligne en rouge : à associer ou à ignorer.</td></tr>
        <tr><td><strong>SKU ignoré</strong></td><td>La ligne ne modifiera pas le stock.</td></tr>
      </tbody></table>
      <h3 class="fba-help-h2" id="fba-help-associer">3. Associer un SKU introuvable</h3>
      <p>Sur une ligne en rouge, un champ de recherche est déjà ouvert :</p>
      <ol class="fba-help-steps">
        <li>Tapez quelques lettres du <strong>nom</strong>, de la <strong>référence</strong> ou l'<strong>EAN</strong> du produit.</li>
        <li>Cliquez sur le bon article dans la liste : chaque résultat affiche sa vignette, sa déclinaison, sa référence et son stock.</li>
        <li>La ligne passe en <strong>Choisi à la main</strong> et le widget de stock se met à jour.</li>
      </ol>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}search.jpg" alt="Recherche d&#x27;un produit pour un SKU introuvable" loading="lazy">
        <figcaption>Recherche d'un produit pour un SKU introuvable</figcaption>
      </figure>
      <p>Si l'article n'est pas vendu sur la boutique, cliquez sur <strong>Ignorer</strong> : la ligne est grisée et le stock ne sera pas modifié.</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}line-ignored.jpg" alt="Une ligne ignorée" loading="lazy">
        <figcaption>Une ligne ignorée</figcaption>
      </figure>
      <p class="fba-help"><i class="icon-info-circle"></i> Votre choix est <strong>mémorisé</strong> : au prochain import, ce SKU sera associé (ou ignoré) automatiquement. Vous pouvez aussi utiliser <strong>Changer de produit</strong> sur une ligne déjà reconnue, par exemple si le produit n'est plus disponible.</p>
      <h3 class="fba-help-h2" id="fba-help-quantite">4. Ajuster une quantité</h3>
      <p>Le champ <strong>Ajouter ou retirer des articles</strong> est prérempli avec la quantité expédiée, en négatif (par exemple <strong>-30</strong>). Modifiez-le si l'envoi réel diffère du fichier : le stock après validation se recalcule immédiatement.</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}widget.jpg" alt="Le widget de stock : 120 en stock, 25 retirés, 95 après validation" loading="lazy" style="max-width:262px">
        <figcaption>Le widget de stock : 120 en stock, 25 retirés, 95 après validation</figcaption>
      </figure>
      <ul class="fba-help-list">
        <li>Le chiffre de gauche est le <strong>stock actuel</strong> de la boutique.</li>
        <li>Le chiffre encadré est le <strong>stock après validation</strong>. Il passe en rouge s'il devient négatif.</li>
        <li>Une valeur positive ajoute du stock, une valeur négative en retire, 0 ne change rien.</li>
      </ul>
      <p class="fba-help"><i class="icon-info-circle"></i> Une quantité modifiée n'est enregistrée qu'à la validation. Si vous quittez la page avant, le champ reprend la quantité du fichier.</p>
      <h3 class="fba-help-h2" id="fba-help-valider">5. Valider l'expédition</h3>
      <p>Tant qu'il reste des lignes à associer, le bouton de validation est désactivé et le nombre de lignes restantes est indiqué :</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}footer-blocked.jpg" alt="Validation bloquée : un SKU reste à associer" loading="lazy">
        <figcaption>Validation bloquée : un SKU reste à associer</figcaption>
      </figure>
      <p>Une fois toutes les lignes associées ou ignorées, cliquez sur <strong>Valider et mettre à jour le stock</strong>, puis confirmez.</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}footer-ready.jpg" alt="Validation possible" loading="lazy">
        <figcaption>Validation possible</figcaption>
      </figure>
      <p>Le stock est mis à jour et l'expédition passe au statut <strong>Validée</strong>. Pour chaque ligne, vous voyez le stock avant et après, la quantité retirée et le numéro du <strong>mouvement de stock</strong> créé :</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}done.jpg" alt="Une expédition validée" loading="lazy">
        <figcaption>Une expédition validée</figcaption>
      </figure>
      <p class="fba-help"><i class="icon-info-circle"></i> Une expédition validée ne peut plus être modifiée, et le même fichier ne peut pas être réimporté : le stock ne peut donc pas être retiré deux fois.</p>
      <h3 class="fba-help-h2" id="fba-help-mouvements">6. Retrouver les mouvements dans PrestaShop</h3>
      <p>Les retraits apparaissent aussi dans <strong>Catalogue &gt; Stocks &gt; Mouvements</strong>, avec le type <strong>Envoi Amazon FBA</strong>, la date et l'employé :</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}native.jpg" alt="Les mouvements « Envoi Amazon FBA » dans la gestion de stock de PrestaShop" loading="lazy">
        <figcaption>Les mouvements « Envoi Amazon FBA » dans la gestion de stock de PrestaShop</figcaption>
      </figure>
      <h3 class="fba-help-h2" id="fba-help-historique">7. Historique des expéditions</h3>
      <p>L'onglet <strong>Historique des expéditions</strong> liste toutes les expéditions, les plus récentes en premier :</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}history.jpg" alt="L&#x27;historique des expéditions" loading="lazy">
        <figcaption>L'historique des expéditions</figcaption>
      </figure>
      <ul class="fba-help-list">
        <li><strong>Détail</strong> ouvre une expédition validée : stock avant/après et mouvement de chaque ligne.</li>
        <li><strong>Continuer</strong> reprend une expédition <strong>À valider</strong>, par exemple après avoir fermé l'onglet. Les associations déjà choisies sont conservées.</li>
      </ul>
      <h3 class="fba-help-h2" id="fba-help-associations">8. Associations SKU</h3>
      <p>L'onglet <strong>Associations SKU</strong> regroupe toutes les correspondances mémorisées :</p>
      <figure class="fba-help-figure">
        <img src="{$fba_help_img|escape:'html':'UTF-8'}mappings.jpg" alt="Les associations SKU mémorisées" loading="lazy">
        <figcaption>Les associations SKU mémorisées</figcaption>
      </figure>
      <ul class="fba-help-list">
        <li><strong>Nouveau SKU</strong> : saisissez un SKU Amazon, puis choisissez son produit ou ignorez-le, avant même de l'importer.</li>
        <li><strong>Changer de produit</strong> : associe le SKU à un autre article (produit remplacé, déclinaison épuisée…).</li>
        <li><strong>Ignorer</strong> : le SKU ne modifiera plus le stock lors des prochains imports.</li>
        <li><strong>Supprimer</strong> : oublie l'association. Au prochain import, le SKU sera de nouveau recherché par référence puis par EAN.</li>
        <li><strong>Filtrer par SKU</strong> : retrouve une association dans une longue liste.</li>
      </ul>
      <h3 class="fba-help-h2" id="fba-help-boutons">Récapitulatif des boutons</h3>
      <table class="fba-help-table"><thead><tr>
<th>Bouton</th><th>Où</th><th>Effet</th>
      </tr></thead><tbody>
        <tr><td><strong>Lire le fichier</strong></td><td>Nouvel import</td><td>Lit le fichier et crée une expédition à valider. Le stock n'est pas modifié.</td></tr>
        <tr><td><strong>Changer de produit</strong></td><td>Expédition, Associations</td><td>Ouvre la recherche pour associer le SKU à un autre produit. Le choix est mémorisé.</td></tr>
        <tr><td><strong>Ignorer</strong></td><td>Expédition, Associations</td><td>Le SKU ne modifie pas le stock. Le choix est mémorisé.</td></tr>
        <tr><td><strong>Valider et mettre à jour le stock</strong></td><td>Expédition</td><td>Retire les quantités, crée les mouvements de stock et verrouille l'expédition.</td></tr>
        <tr><td><strong>Supprimer le brouillon</strong></td><td>Expédition à valider</td><td>Supprime l'expédition non validée. Le stock n'a pas été modifié.</td></tr>
        <tr><td><strong>Continuer</strong></td><td>Historique</td><td>Reprend une expédition à valider.</td></tr>
        <tr><td><strong>Détail</strong></td><td>Historique</td><td>Affiche une expédition validée.</td></tr>
        <tr><td><strong>Supprimer</strong></td><td>Associations</td><td>Oublie une association mémorisée.</td></tr>
      </tbody></table>
      <h3 class="fba-help-h2" id="fba-help-faq">Questions fréquentes</h3>
      <div class="fba-help-faq">
        <details><summary>Puis-je importer un fichier sans modifier le stock ?</summary><p>Oui. L'import crée seulement une expédition <strong>À valider</strong>. Le stock n'est modifié qu'au clic sur <strong>Valider et mettre à jour le stock</strong>.</p></details>
        <details><summary>J'ai fermé l'onglet avant de valider. Ai-je perdu mon travail ?</summary><p>Non. L'expédition reste <strong>À valider</strong> dans l'historique, avec les associations déjà choisies. Cliquez sur <strong>Continuer</strong> pour la reprendre. Seules les quantités modifiées à la main sont à ressaisir.</p></details>
        <details><summary>Que se passe-t-il si j'importe deux fois le même fichier ?</summary><p>Si l'expédition est déjà validée, l'import est refusé et rien n'est retiré une seconde fois. Si elle est encore à valider, le nouvel import remplace l'ancien brouillon.</p></details>
        <details><summary>Un SKU correspond à un produit à déclinaisons.</summary><p>Associez-le à la déclinaison précise (taille, couleur…). Le produit parent n'est pas proposé, car son stock est la somme de ses déclinaisons.</p></details>
        <details><summary>Le produit trouvé n'est pas le bon.</summary><p>Cliquez sur <strong>Changer de produit</strong> sur la ligne et choisissez le bon article : la correction est mémorisée pour les prochains imports.</p></details>
        <details><summary>Le stock après validation est en rouge.</summary><p>Le stock deviendrait négatif : la boutique n'a pas assez d'articles selon PrestaShop. Vérifiez la quantité ou corrigez d'abord le stock du produit. La validation reste possible.</p></details>
        <details><summary>Le fichier est refusé.</summary><p>Vérifiez qu'il s'agit bien du CSV ou TSV téléchargé depuis Seller Central (et non du PDF des étiquettes) et qu'il fait moins de 5 Mo.</p></details>
        <details><summary>Le nombre d'unités lu ne correspond pas au fichier.</summary><p>Un avertissement s'affiche après l'import si le total lu diffère du total annoncé par Amazon, ou si un SKU apparaît plusieurs fois (les quantités sont alors additionnées).</p></details>
        <details><summary>Je me suis trompé dans une validation.</summary><p>Une expédition validée ne peut pas être annulée. Corrigez le stock depuis la fiche produit : la correction apparaîtra à côté du mouvement « Envoi Amazon FBA ».</p></details>
        <details><summary>Que se passe-t-il si je désinstalle le module ?</summary><p>L'historique des expéditions et les associations mémorisées sont supprimés. Les mouvements de stock et le motif « Envoi Amazon FBA » sont conservés.</p></details>
      </div>
    </div>
  </div>
</div>
