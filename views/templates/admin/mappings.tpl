<div class="panel">
  <h3><i class="icon-link"></i> {l s='Associations SKU mémorisées' mod='fbastockimport'} <span class="badge">{$fba_maps|@count}</span></h3>
  <p>
    {l s='Quand un SKU Amazon ne correspond pas à une référence PrestaShop, l\'association choisie est mémorisée ici et réutilisée aux imports suivants. Tu peux la modifier (par exemple si le produit n\'est plus disponible), la passer en « ignoré » ou la supprimer.' mod='fbastockimport'}
  </p>
  <form method="get" action="index.php" class="form-inline fba-map-search">
    {foreach $smarty.get as $k => $v}{if $k != 'q' && !is_array($v)}<input type="hidden" name="{$k|escape:'html':'UTF-8'}" value="{$v|escape:'html':'UTF-8'}">{/if}{/foreach}
    <input type="text" name="q" class="form-control" value="{$fba_search|escape:'html':'UTF-8'}" placeholder="{l s='Filtrer par SKU' mod='fbastockimport'}">
    <button class="btn btn-default"><i class="icon-search"></i></button>
  </form>

  <table class="table fba-lines fba-maps">
    <thead>
      <tr>
        <th>{l s='SKU Amazon' mod='fbastockimport'}</th>
        <th>{l s='Produit PrestaShop' mod='fbastockimport'}</th>
        <th class="text-right">{l s='Stock actuel' mod='fbastockimport'}</th>
        <th>{l s='Modifiée le' mod='fbastockimport'}</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <tr class="fba-line fba-new-map" data-sku="">
        <td><input type="text" class="form-control js-fba-new-sku" placeholder="{l s='Nouveau SKU' mod='fbastockimport'}"></td>
        <td class="fba-product-cell" colspan="4">
          <div class="fba-product-display"><span class="text-muted">{l s='Saisis un SKU puis choisis le produit ou ignore-le.' mod='fbastockimport'}</span></div>
          {include file="./_picker.tpl"}
        </td>
      </tr>
      {foreach $fba_maps as $map}
        <tr class="fba-line{if $map.ignored} fba-ignored{/if}{if !$map.ignored && !$map.product} fba-unresolved{/if}" data-sku="{$map.sku|escape:'html':'UTF-8'}">
          <td><code>{$map.sku|escape:'html':'UTF-8'}</code></td>
          <td class="fba-product-cell">
            {if !$map.ignored && !$map.product}
              <div class="fba-product-display"><span class="label label-danger">{l s='Produit supprimé' mod='fbastockimport'}</span></div>
            {else}
              {include file="./_product.tpl" p=$map.product ignored=$map.ignored source='' url=''}
            {/if}
            {include file="./_picker.tpl"}
          </td>
          <td class="text-right js-fba-stock">{if $map.product}{$map.product.quantity|intval}{else}&ndash;{/if}</td>
          <td>{dateFormat date=$map.date_upd full=1}</td>
          <td class="text-right">
            <form method="post" action="{$fba_urls.mappings|escape:'html':'UTF-8'}" class="fba-inline-form">
              <input type="hidden" name="sku" value="{$map.sku|escape:'html':'UTF-8'}">
              <button type="submit" name="submitFbaDeleteMapping" class="btn btn-default btn-xs js-fba-confirm"
                      data-confirm="{l s='Supprimer cette association ? Le SKU sera de nouveau recherché par référence au prochain import.' mod='fbastockimport'}">
                <i class="icon-trash"></i> {l s='Supprimer' mod='fbastockimport'}
              </button>
            </form>
          </td>
        </tr>
      {/foreach}
    </tbody>
  </table>
</div>
