{* Affiche le produit associé à une ligne ou à un SKU. Variables : $p (produit ou null), $ignored, $source, $url *}
<div class="fba-product-display">
  {if $ignored}
    <span class="label label-default">{l s='Ignoré' mod='fbastockimport'}</span>
    <span class="text-muted">{l s='Ce SKU ne modifie pas le stock.' mod='fbastockimport'}</span>
  {elseif $p}
    {if $url}<a href="{$url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{$p.name|escape:'html':'UTF-8'}</a>{else}{$p.name|escape:'html':'UTF-8'}{/if}
    <br><small class="text-muted">{l s='Réf.' mod='fbastockimport'} {$p.reference|escape:'html':'UTF-8'|default:'—'}</small>
    {if isset($source) && $source}
      {if $source == 'memory'}<span class="label label-info">{l s='mémorisé' mod='fbastockimport'}</span>
      {elseif $source == 'reference'}<span class="label label-success">{l s='même référence' mod='fbastockimport'}</span>
      {elseif $source == 'ean'}<span class="label label-warning">{l s='trouvé par EAN' mod='fbastockimport'}</span>
      {elseif $source == 'manual'}<span class="label label-info">{l s='choisi à la main' mod='fbastockimport'}</span>{/if}
    {/if}
  {else}
    <span class="label label-danger">{l s='Aucun produit trouvé' mod='fbastockimport'}</span>
  {/if}
</div>
