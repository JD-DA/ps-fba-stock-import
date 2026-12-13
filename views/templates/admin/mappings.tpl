<div class="panel fba-panel">
  <div class="fba-header">
    <div>
      <div class="fba-kicker">{l s='Correspondances mémorisées' mod='fbastockimport'}</div>
      <div class="fba-title-ref">{l s='Associations SKU' mod='fbastockimport'} <span class="fba-count">{$fba_maps|@count}</span></div>
      <div class="fba-subtitle">
        {l s='Quand un SKU Amazon ne correspond à aucune référence PrestaShop, l\'association choisie est mémorisée ici et réutilisée aux imports suivants. Vous pouvez la changer (par exemple si le produit n\'est plus disponible), la passer en « ignoré » ou la supprimer.' mod='fbastockimport'}
      </div>
    </div>
    <form method="get" action="index.php" class="fba-search-form">
      {foreach $smarty.get as $k => $v}{if $k != 'q' && !is_array($v)}<input type="hidden" name="{$k|escape:'html':'UTF-8'}" value="{$v|escape:'html':'UTF-8'}">{/if}{/foreach}
      <div class="input-group">
        <input type="text" name="q" class="form-control" value="{$fba_search|escape:'html':'UTF-8'}" placeholder="{l s='Filtrer par SKU' mod='fbastockimport'}">
        <span class="input-group-btn"><button class="btn btn-default"><i class="icon-search"></i></button></span>
      </div>
    </form>
  </div>

  <table class="fba-table fba-maps">
    <thead>
      <tr>
        <th class="fba-col-sku-only">{l s='SKU Amazon' mod='fbastockimport'}</th>
        <th class="fba-col-product">{l s='Produit PrestaShop' mod='fbastockimport'}</th>
        <th class="fba-col-qty">{l s='Stock actuel' mod='fbastockimport'}</th>
        <th class="fba-col-date">{l s='Modifiée le' mod='fbastockimport'}</th>
        <th class="fba-col-actions"></th>
      </tr>
    </thead>
    <tbody>
      <tr class="fba-line fba-new-map" data-sku="">
        <td class="fba-col-sku-only">
          <input type="text" class="form-control js-fba-new-sku" placeholder="{l s='Nouveau SKU…' mod='fbastockimport'}">
        </td>
        <td class="fba-product-cell" colspan="4">
          <div class="fba-product-display"><div class="fba-product-meta">{l s='Saisissez un SKU, puis choisissez le produit correspondant ou ignorez-le.' mod='fbastockimport'}</div></div>
          {include file="./_picker.tpl"}
        </td>
      </tr>
      {foreach $fba_maps as $map}
        <tr class="fba-line{if $map.ignored} fba-ignored{/if}{if !$map.ignored && !$map.product} fba-unresolved{/if}" data-sku="{$map.sku|escape:'html':'UTF-8'}">
          <td class="fba-col-sku-only"><div class="fba-sku">{$map.sku|escape:'html':'UTF-8'}</div></td>
          <td class="fba-col-product fba-product-cell">
            {include file="./_product.tpl" p=$map.product ignored=$map.ignored source='' url=$map.product_url}
            {include file="./_picker.tpl"}
          </td>
          <td class="fba-col-qty"><div class="fba-qty js-fba-stock">{if $map.product}{$map.product.quantity|intval}{else}&ndash;{/if}</div></td>
          <td class="fba-col-date fba-muted">{dateFormat date=$map.date_upd full=1}</td>
          <td class="fba-col-actions">
            <form method="post" action="{$fba_urls.mappings|escape:'html':'UTF-8'}" class="fba-inline-form">
              <input type="hidden" name="sku" value="{$map.sku|escape:'html':'UTF-8'}">
              <button type="submit" name="submitFbaDeleteMapping" class="fba-link fba-link-danger js-fba-confirm"
                      data-confirm="{l s='Supprimer cette association ? Le SKU sera de nouveau recherché par référence au prochain import.' mod='fbastockimport'}">
                <i class="icon-trash"></i> {l s='Supprimer' mod='fbastockimport'}
              </button>
            </form>
          </td>
        </tr>
      {foreachelse}
        <tr><td colspan="5" class="fba-empty">{l s='Aucune association mémorisée.' mod='fbastockimport'}</td></tr>
      {/foreach}
    </tbody>
  </table>
</div>
